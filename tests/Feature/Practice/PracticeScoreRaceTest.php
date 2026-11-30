<?php

declare(strict_types=1);

/*
 * The rating points of the practice under real parallel transactions (docs/44 §3.3; task T3), PostgreSQL only:
 *   - two finishes of one timed game whose clock ran out (a read that closes it, a late answer, the sweep) settle it ONCE: one credit,
 *     the day counted once, every worker lands on `finished` / `time_over`;
 *   - two sessions of one learner settled at the same instant with two paid sessions behind them: exactly one takes the third slot, the
 *     other is journaled with 0 (the day row serialises them);
 *   - the finishing answer of a practice session, a training answer and a correction of the same day of one learner at the same instant:
 *     no deadlock (`practice_sessions → practice_records → learner_score_days` against `training_sessions → word_repetitions →
 *     learner_lexemes → learner_score_days` against `league_groups(S) → learner_lexemes → learner_score_days`), the day equals its journal.
 * Committed rows: DatabaseTruncation. Skipped on sqlite.
 */

use App\Domain\Billing\Enums\Plan;
use App\Domain\Engagement\Enums\ScoreSource;
use App\Domain\Engagement\Services\Scoring\ScoreCorrectionService;
use App\Domain\Learning\Contracts\AnswerScoreRecorder;
use App\Domain\Learning\DTO\CardStateBefore;
use App\Domain\Learning\DTO\ScoredAnswer;
use App\Domain\Learning\Enums\AnswerVerdict;
use App\Domain\Learning\Enums\RepetitionState;
use App\Domain\Learning\Exceptions\ReviewSubmissionException;
use App\Domain\Learning\Services\ReviewSubmissionService;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\DTO\ScoredSession;
use App\Domain\Practice\Enums\PracticeMode;
use App\Domain\Practice\Exceptions\PracticeException;
use App\Domain\Practice\Services\PracticeSessionService;
use App\Models\Learner;
use App\Models\LearnerLexeme;
use App\Models\LearnerScoreDay;
use App\Models\Lexeme;
use App\Models\PracticeSession;
use App\Models\ScoreCredit;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WordRepetition;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CardAnswers;
use Tests\Support\Game\GameRace;
use Tests\Support\HotPathFixtures as Fx;
use Tests\Support\Practice\PairsTimedKit;
use Tests\Support\Practice\PracticeKit;

$onPostgres = (getenv('DB_CONNECTION') ?: 'sqlite') === 'pgsql';

if (! $onPostgres) {
    it('races the practice points on PostgreSQL', function (): void {})
        ->skip('Requires PostgreSQL (DB_CONNECTION=pgsql): real parallel transactions need committed rows and row locks.');

    return;
}

uses(DatabaseTruncation::class);

beforeEach(function (): void {
    if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
        $this->markTestSkipped('Needs the pcntl and posix extensions to fork workers.');
    }
    CarbonImmutable::setTestNow('2026-11-18 05:00:00'); // Wednesday 10:00 in Tashkent
    PracticeKit::openAccess();
    config([
        'leagues.timezone' => 'Asia/Tashkent',
        'leagues.scoring.mode' => 'live',
        'leagues.scoring.practice_enabled' => true,
        'leagues.scoring.versions.2.starts_on' => '2026-11-01',
        'leagues.enabled' => false,
    ]);
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
    DB::reconnect();
    $this->truncateTablesForAllConnections();
});

/** A started timed game with `$matched` right matches of its first round. @return array{0: int, 1: int, 2: string, 3: string, 4: string} learner, session, element, an open left, its right */
function psrTimedGame(int $matched): array
{
    [$learner, $course] = PairsTimedKit::world();
    $learner->forceFill(['timezone' => 'Asia/Tashkent'])->save();
    $service = app(PracticeSessionService::class);
    $session = $service->open($learner, PracticeMode::PairsTimed, $course->slug, null, 'hub', false, null);
    $service->start($session, $learner);

    $element = $session->snapshot['elements'][0];
    $lefts = array_column($element['left'], 'id');
    for ($i = 0; $i < $matched; $i++) {
        $service->answer($session->id, $learner, (string) Str::uuid(), $element['id'], ['left_id' => $lefts[$i], 'right_id' => $element['pairs'][$lefts[$i]]], null);
    }

    return [$learner->id, $session->id, $element['id'], $lefts[$matched], $element['pairs'][$lefts[$matched]]];
}

it('settles a timed game whose clock ran out once, whoever closes it: a late answer, two reads and the sweep at the same instant', function (): void {
    [$learnerId, $sessionId, $elementId, $left, $right] = psrTimedGame(3);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-18 05:01:02')); // 2 s past the deadline, 0.5 s past the grace

    // A late answer is refused (time over / closed) - a result, not a crash.
    $answer = function () use ($sessionId, $learnerId, $elementId, $left, $right): string {
        try {
            return (string) app(PracticeSessionService::class)->answer($sessionId, GameRace::learner($learnerId), (string) Str::uuid(), $elementId, ['left_id' => $left, 'right_id' => $right], null)->result['verdict'];
        } catch (PracticeException $e) {
            return $e->errorCode;
        }
    };
    $read = fn (): string => app(PracticeSessionService::class)->find(GameRace::learner($learnerId), $sessionId)->status->value;
    $sweep = fn (): int => app(PracticeSessionService::class)->closeExpired();

    $results = GameRace::run([$answer, $read, $read, $sweep, $answer]);

    $row = PracticeSession::query()->findOrFail($sessionId);
    expect(GameRace::crashes($results))->toBe([])
        ->and([$results[0]['value'], $results[4]['value']])->each->toBeIn(['practice_time_over', 'practice_session_closed'])
        ->and([$results[1]['value'], $results[2]['value']])->toBe(['finished', 'finished'])
        ->and($row->finish_reason?->value)->toBe('time_over')
        ->and([$row->rating_earned, $row->rating_week, $row->rating_month])->toBe([3, 3, 3])
        ->and(ScoreCredit::query()->where('source', 'practice')->count())->toBe(1)
        ->and(LearnerScoreDay::query()->where('learner_id', $learnerId)->sole()->week_practice)->toBe(3)
        ->and(LearnerScoreDay::query()->where('learner_id', $learnerId)->sole()->practice_count)->toBe(1);
});

it('gives the third paid slot of the day to exactly one of two sessions settled at the same instant', function (): void {
    $learner = Learner::factory()->create()->id;
    $now = CarbonImmutable::now();
    $settle = fn (int $sessionId): int => DB::transaction(function () use ($learner, $sessionId, $now): int {
        $outcome = app(SessionScoreRecorder::class)->recordSession(new ScoredSession($learner, $sessionId, PracticeMode::Collocation, 5, true, Plan::Free, $now));
        usleep(30_000); // the rest of the finish, the locks held

        return $outcome->weekAdded;
    });
    // Two paid sessions behind.
    $settle(1);
    $settle(2);

    $results = GameRace::run([fn (): int => $settle(3), fn (): int => $settle(4), fn (): int => $settle(3)]);

    $day = LearnerScoreDay::query()->where('learner_id', $learner)->sole();
    expect(GameRace::crashes($results))->toBe([])
        ->and(collect($results)->pluck('value')->sort()->values()->all())->toBe([0, 0, 5]) // one slot, one repeat of a session
        ->and($day->week_practice_sessions)->toBe(3)
        ->and($day->week_practice)->toBe(15)
        ->and($day->practice_count)->toBe(4)
        ->and(ScoreCredit::query()->where('source', 'practice')->count())->toBe(4);
});

it('does not deadlock the finishing answer of a practice session against a training answer and a correction of the same day', function (): void {
    // The practice: a fake collocation of five, four answered right, the fifth finishes it.
    [$course, $lesson] = PracticeKit::course();
    $learner = Learner::factory()->onboarded()->create(['timezone' => 'Asia/Tashkent', 'interface_locale' => 'ru']);
    PracticeKit::words($lesson, 8, $learner, state: 'review');
    PracticeKit::fake(PracticeMode::Collocation, candidates: 5);
    $service = app(PracticeSessionService::class);
    $practice = $service->open($learner, PracticeMode::Collocation, $course->slug, null, 'hub', false, null);
    $elements = $practice->snapshot['elements'];
    foreach (array_slice($elements, 0, 4) as $element) {
        $service->answer($practice->id, $learner, (string) Str::uuid(), $element['id'], ['text' => $element['expected']], null);
    }
    $lastElement = $elements[4];

    // The training: two due words of another course, their own lexemes; one credited already (the correction has something to void).
    ['words' => $words] = Fx::course([1 => [1 => 6]]);
    foreach ($words['1.1']['active'] as $wordId) {
        DB::table('words')->where('id', $wordId)->update(['lexeme_id' => Lexeme::factory()->create()->id]);
    }
    [$w1, $w2] = $words['1.1']['active'];
    foreach ([$w1, $w2] as $wordId) {
        WordRepetition::factory()->create([
            'learner_id' => $learner->id, 'word_id' => $wordId, 'state' => RepetitionState::Review->value, 'repetitions' => 1, 'interval_days' => 5,
            'last_reviewed_at' => now()->subDays(5)->subHour(), 'next_review_at' => now()->subHour(), 'easiness_factor' => 2.5,
            'is_hard' => false, 'last_quality' => 4, 'lapses' => 0, 'meta' => [],
        ]);
        LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => (int) DB::table('words')->where('id', $wordId)->value('lexeme_id'), 'confirmed_on' => '2026-10-01']);
    }
    $voided = Lexeme::factory()->create()->id;
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $voided, 'confirmed_on' => '2026-10-01']);
    DB::transaction(fn () => app(AnswerScoreRecorder::class)->record(new ScoredAnswer(
        $learner->id, $voided, 99, ScoreSource::Training, 7, AnswerVerdict::Passed,
        new CardStateBefore(RepetitionState::Review, 3, CarbonImmutable::now()->subDays(3)->subHour()), Plan::Free, CarbonImmutable::now(),
    )));
    $creditId = ScoreCredit::query()->where('lexeme_id', $voided)->sole()->id;
    $trainingSession = TrainingSession::factory()->personal($learner, 'daily_review')->create()->id;
    $admin = User::factory()->create(['is_active' => true])->id;
    $learnerId = $learner->id;
    $practiceId = $practice->id;

    $trainingAnswer = function (int $wordId) use ($trainingSession, $learnerId): string {
        try {
            $accepted = app(ReviewSubmissionService::class)->submitAnswer(
                TrainingSession::query()->findOrFail($trainingSession), GameRace::learner($learnerId), $wordId,
                CardAnswers::correctAnswer(['word_id' => $wordId, 'prompt' => ['type' => 'meaning']]), 900,
            );
        } catch (ReviewSubmissionException $e) {
            return $e->errorCode;
        }

        return (string) $accepted->score?->reason->value;
    };

    $results = GameRace::run([
        fn (): string => app(PracticeSessionService::class)->answer($practiceId, GameRace::learner($learnerId), (string) Str::uuid(), $lastElement['id'], ['text' => $lastElement['expected']], null)->session->status,
        fn (): string => $trainingAnswer($w1),
        fn (): string => $trainingAnswer($w2),
        fn (): string => app(ScoreCorrectionService::class)->void(GameRace::learner($learnerId), '2026-11-18', [$creditId], 'race', User::query()->findOrFail($admin))->changed() ? 'voided' : 'unchanged',
    ]);

    expect(GameRace::crashes($results))->toBe([])
        ->and(collect($results)->pluck('value')->all())->toBe(['finished', 'credited', 'credited', 'voided']);

    // The day equals its journal: 5 practice + 3 + 3 of the training (the voided 3 are out, their slot replayed away).
    $day = LearnerScoreDay::query()->where('learner_id', $learnerId)->sole();
    $journal = (int) ScoreCredit::query()->where('learner_id', $learnerId)->whereNull('voided_at')->sum('week_points');
    expect($day->week_points)->toBe($journal)
        ->and($day->week_points)->toBe(11)
        ->and($day->week_practice)->toBe(5)
        ->and($day->week_review)->toBe(2)
        ->and(PracticeSession::query()->findOrFail($practiceId)->rating_week)->toBe(5);
});
