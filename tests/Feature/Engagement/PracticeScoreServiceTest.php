<?php

declare(strict_types=1);

/*
 * The rating points of one finished practice session (docs/44 §2.2, §3.2; task T3): PracticeScoreService through its contract, inside a
 * transaction as the finish calls it. The matrix: 1 a first-try right element, 20 a session at most, the first three sessions of the
 * rating day that earned anything - the fourth is journaled with 0; nothing earned, a session the rules do not pay, the points off or
 * the practice switched off write nothing; the practice sits ON TOP of the day cap of the word points; two counts with their own
 * versions; shadow; the seat in the week after the first credit of the day; one credit per session; the statement budget. The HTTP side
 * (the finish of a real session, the summary) is PracticeScoreSessionTest; the races - PracticeScoreRaceTest (PostgreSQL).
 */

use App\Domain\Billing\Enums\Plan;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScoreKind;
use App\Domain\Engagement\Enums\ScoreSource;
use App\Domain\Learning\Contracts\AnswerScoreRecorder;
use App\Domain\Learning\DTO\CardStateBefore;
use App\Domain\Learning\DTO\ScoredAnswer;
use App\Domain\Learning\Enums\AnswerVerdict;
use App\Domain\Learning\Enums\RepetitionState;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\DTO\PracticeScoreOutcome;
use App\Domain\Practice\DTO\ScoredSession;
use App\Domain\Practice\Enums\PracticeMode;
use App\Domain\Practice\Enums\PracticeScoreReason;
use App\Models\LeagueGroup;
use App\Models\LeagueMember;
use App\Models\Learner;
use App\Models\LearnerLexeme;
use App\Models\LearnerScoreDay;
use App\Models\LearnerScorePeriod;
use App\Models\Lexeme;
use App\Models\ScoreCredit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\QueryLog;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('leagues.timezone', 'Asia/Tashkent');
    config()->set('leagues.scoring.mode', 'live');
    config()->set('leagues.scoring.practice_enabled', true);
    config()->set('leagues.scoring.versions.2.starts_on', '2027-02-01');
    config()->set('leagues.enabled', false);
});

function pssAt(string $local): CarbonImmutable
{
    return CarbonImmutable::parse($local, 'Asia/Tashkent')->utc();
}

function pssRecord(int $learnerId, int $sessionId, int $earned, CarbonImmutable $now, bool $eligible = true, Plan|Closure $plan = Plan::Free): PracticeScoreOutcome
{
    return DB::transaction(fn (): PracticeScoreOutcome => app(SessionScoreRecorder::class)->recordSession(
        new ScoredSession($learnerId, $sessionId, PracticeMode::PairsTimed, $earned, $eligible, $plan, $now),
    ));
}

/** @return list<string> the statements of one recorded session */
function pssStatements(int $learnerId, int $sessionId, int $earned, CarbonImmutable $now, bool $eligible = true): array
{
    return DB::transaction(fn (): array => QueryLog::during(fn () => pssRecord($learnerId, $sessionId, $earned, $now, $eligible)));
}

function pssDay(int $learnerId, string $day): ?LearnerScoreDay
{
    return LearnerScoreDay::query()->where('learner_id', $learnerId)->whereDate('rating_day', $day)->first();
}

/** A due long repetition of a fresh confirmed lexeme: 5 word points. */
function pssWord(int $learnerId, CarbonImmutable $now): void
{
    $lexeme = Lexeme::factory()->create()->id;
    LearnerLexeme::factory()->create(['learner_id' => $learnerId, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);
    DB::transaction(fn () => app(AnswerScoreRecorder::class)->record(new ScoredAnswer(
        $learnerId, $lexeme, 1, ScoreSource::Training, 7, AnswerVerdict::Passed,
        new CardStateBefore(RepetitionState::Review, 8, $now->subDays(8)->subHour()), Plan::Free, $now,
    )));
}

it('credits a finished session its first-try right elements: the day row, both counts, the journal row of the session', function (): void {
    $learner = Learner::factory()->create();
    $now = pssAt('2027-02-10 12:00');

    $outcome = pssRecord($learner->id, 501, 12, $now);

    expect($outcome->reason)->toBe(PracticeScoreReason::Credited)
        ->and($outcome->earned)->toBe(12)
        ->and($outcome->weekAdded)->toBe(12)
        ->and($outcome->monthAdded)->toBe(12)
        ->and($outcome->visible)->toBeTrue()
        ->and($outcome->firstCreditOfDay)->toBeTrue()
        ->and($outcome->firstCreditOfWeek)->toBeTrue()
        ->and($outcome->credited())->toBeTrue()
        ->and($outcome->sessionColumns())->toBe(['rating_earned' => 12, 'rating_week' => 12, 'rating_month' => 12])
        ->and($outcome->week?->points)->toBe(12)
        ->and($outcome->week?->wordPoints())->toBe(0)
        ->and($outcome->week?->practicePoints)->toBe(12)
        ->and($outcome->week?->practiceSessions)->toBe(1)
        ->and($outcome->week?->practiceSessionsLimit)->toBe(3)
        ->and($outcome->week?->practicePerSession)->toBe(20)
        ->and($outcome->week?->cap)->toBe(100)
        ->and($outcome->week?->dayMax())->toBe(160)
        ->and($outcome->week?->category)->toBe(ScoreCategory::Free);

    $day = pssDay($learner->id, '2027-02-10');
    expect($day?->week_points)->toBe(12)
        ->and($day?->week_practice)->toBe(12)
        ->and($day?->week_practice_sessions)->toBe(1)
        ->and($day?->month_points)->toBe(12)
        ->and($day?->month_practice)->toBe(12)
        ->and($day?->month_practice_sessions)->toBe(1)
        ->and($day?->practice_count)->toBe(1)
        ->and($day?->practice_raw)->toBe(12)
        ->and($day?->raw_points)->toBe(0)
        ->and($day?->new_count + $day?->review_count)->toBe(0)
        ->and($day?->week_version)->toBe(2)
        ->and(LearnerScorePeriod::query()->where('learner_id', $learner->id)->count())->toBe(2);

    $credit = ScoreCredit::query()->sole();
    expect($credit->source)->toBe(ScoreSource::Practice)
        ->and($credit->source_id)->toBe(501)
        ->and($credit->kind)->toBe(ScoreKind::Practice)
        ->and($credit->lexeme_id)->toBeNull()
        ->and($credit->word_id)->toBeNull()
        ->and($credit->raw_points)->toBe(12)
        ->and($credit->week_points)->toBe(12)
        ->and($credit->month_points)->toBe(12)
        ->and($credit->rating_day->toDateString())->toBe('2027-02-10')
        ->and(LearnerLexeme::query()->count())->toBe(0);
});

it('pays 20 a session at most and the first three sessions of the day that earned anything: the fourth is journaled with 0', function (): void {
    $learner = Learner::factory()->create();
    $now = pssAt('2027-02-10 12:00');

    $a = pssRecord($learner->id, 1, 27, $now);
    $b = pssRecord($learner->id, 2, 8, $now->addMinutes(2));
    $z = pssRecord($learner->id, 3, 0, $now->addMinutes(3));   // nothing earned: no slot
    $c = pssRecord($learner->id, 4, 5, $now->addMinutes(4));
    $d = pssRecord($learner->id, 5, 20, $now->addMinutes(5));  // the fourth paid-or-not session

    expect([$a->weekAdded, $b->weekAdded, $z->weekAdded, $c->weekAdded, $d->weekAdded])->toBe([20, 8, 0, 5, 0])
        ->and($z->reason)->toBe(PracticeScoreReason::Nothing)
        ->and($d->reason)->toBe(PracticeScoreReason::Limit)
        ->and($d->earned)->toBe(20)
        ->and($d->sessionColumns())->toBe(['rating_earned' => 20, 'rating_week' => 0, 'rating_month' => 0])
        ->and($d->week?->practiceSessions)->toBe(3)
        ->and($d->firstCreditOfDay)->toBeFalse();

    $day = pssDay($learner->id, '2027-02-10');
    expect($day?->week_points)->toBe(33)
        ->and($day?->week_practice)->toBe(33)
        ->and($day?->week_practice_sessions)->toBe(3)
        ->and($day?->month_practice_sessions)->toBe(3)
        ->and($day?->practice_count)->toBe(4)
        ->and($day?->practice_raw)->toBe(60)
        ->and(ScoreCredit::query()->count())->toBe(4)
        ->and(ScoreCredit::query()->where('source_id', 5)->sole()->week_points)->toBe(0)
        ->and(ScoreCredit::query()->where('source_id', 5)->sole()->raw_points)->toBe(20);
});

it('writes one credit per session: a second settlement of the same session changes nothing', function (): void {
    $learner = Learner::factory()->create();
    $now = pssAt('2027-02-10 12:00');

    pssRecord($learner->id, 77, 10, $now);
    $again = pssRecord($learner->id, 77, 15, $now->addMinute());

    expect($again->reason)->toBe(PracticeScoreReason::Already)
        ->and($again->credited())->toBeFalse()
        ->and(ScoreCredit::query()->count())->toBe(1)
        ->and(pssDay($learner->id, '2027-02-10')?->week_points)->toBe(10)
        ->and(pssDay($learner->id, '2027-02-10')?->practice_count)->toBe(1);
});

it('writes nothing - not a statement - with the points off, the practice switched off, a session the rules do not pay or nothing earned', function (): void {
    $learner = Learner::factory()->create();
    $now = pssAt('2027-02-10 12:00');

    config()->set('leagues.scoring.mode', 'off');
    expect(app(SessionScoreRecorder::class)->recordsPractice())->toBeFalse()
        ->and(pssStatements($learner->id, 1, 10, $now))->toBe([])
        ->and(pssRecord($learner->id, 1, 10, $now)->reason)->toBe(PracticeScoreReason::Off);

    config()->set('leagues.scoring.mode', 'live');
    config()->set('leagues.scoring.practice_enabled', false);
    expect(app(SessionScoreRecorder::class)->recordsPractice())->toBeFalse()
        ->and(pssStatements($learner->id, 1, 10, $now))->toBe([])
        ->and(app(AnswerScoreRecorder::class)->records())->toBeTrue(); // the words go on

    config()->set('leagues.scoring.practice_enabled', true);
    expect(pssStatements($learner->id, 1, 10, $now, eligible: false))->toBe([])
        ->and(pssRecord($learner->id, 1, 10, $now, eligible: false)->reason)->toBe(PracticeScoreReason::Unpaid)
        ->and(pssRecord($learner->id, 1, 10, $now, eligible: false)->sessionColumns())->toBe(['rating_earned' => 10, 'rating_week' => null, 'rating_month' => null])
        ->and(pssStatements($learner->id, 1, 0, $now))->toBe([])
        ->and(pssRecord($learner->id, 1, 0, $now)->reason)->toBe(PracticeScoreReason::Nothing)
        ->and(LearnerScoreDay::query()->count())->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(0);
});

it('sits on top of the cap of the word points: a capped day still pays the practice, and the practice never eats the word cap', function (): void {
    $learner = Learner::factory()->create();
    $now = pssAt('2027-02-10 09:00');
    pssWord($learner->id, $now); // the day: 5 word points
    LearnerScoreDay::query()->where('learner_id', $learner->id)->update(['week_points' => 100, 'month_points' => 100, 'week_capped_at' => $now, 'month_capped_at' => $now]);

    $game = pssRecord($learner->id, 9, 20, $now->addMinute());
    expect($game->weekAdded)->toBe(20)
        ->and($game->week?->points)->toBe(120)
        ->and($game->week?->wordPoints())->toBe(100);

    // A word after the game: the cap of the words is reached - 0 - while the day holds 120.
    pssWord($learner->id, $now->addMinutes(2));
    $day = pssDay($learner->id, '2027-02-10');
    expect($day?->week_points)->toBe(120)
        ->and($day?->week_practice)->toBe(20)
        ->and($day?->review_count)->toBe(2)
        ->and(ScoreCredit::query()->where('kind', 'long')->orderByDesc('id')->first()?->week_points)->toBe(0);

    // The other way round: 60 of practice first, then the words still have their whole cap.
    $other = Learner::factory()->create();
    foreach ([1, 2, 3] as $i) {
        pssRecord($other->id, 100 + $i, 20, $now->addMinutes($i));
    }
    pssWord($other->id, $now->addMinutes(10));
    expect(pssDay($other->id, '2027-02-10')?->week_points)->toBe(65)
        ->and(pssDay($other->id, '2027-02-10')?->week_capped_at)->toBeNull();
});

it('counts in each period by its own version: a week still on v1 gets nothing, the v2 month its points', function (): void {
    config()->set('leagues.scoring.versions.2.starts_on', '2027-04-01'); // Thursday: the week of 29 March is v1, April v2
    $learner = Learner::factory()->create();

    $outcome = pssRecord($learner->id, 11, 15, pssAt('2027-04-01 10:00'));

    expect($outcome->reason)->toBe(PracticeScoreReason::Credited)
        ->and([$outcome->weekAdded, $outcome->monthAdded])->toBe([0, 15])
        ->and($outcome->week?->version)->toBe(1)
        ->and($outcome->week?->cap)->toBeNull()
        ->and($outcome->month?->version)->toBe(2)
        ->and($outcome->visible)->toBeTrue()
        ->and($outcome->sessionColumns())->toBe(['rating_earned' => 15, 'rating_week' => null, 'rating_month' => 15])
        ->and(pssDay($learner->id, '2027-04-01')?->week_points)->toBe(0)
        ->and(pssDay($learner->id, '2027-04-01')?->month_practice)->toBe(15);
});

it('records without counting in shadow and in live before the start: journaled, 0 everywhere, nothing shown', function (string $mode, string $startsOn): void {
    config()->set('leagues.scoring.mode', $mode);
    config()->set('leagues.scoring.versions.2.starts_on', $startsOn);
    $learner = Learner::factory()->create();

    $outcome = pssRecord($learner->id, 12, 15, pssAt('2027-02-10 10:00'));

    expect($outcome->reason)->toBe(PracticeScoreReason::Credited)
        ->and([$outcome->weekAdded, $outcome->monthAdded])->toBe([0, 0])
        ->and($outcome->visible)->toBeFalse()
        // nothing to show the learner: the session keeps NULL columns (review finding 1), the journal keeps the credit
        ->and($outcome->sessionColumns())->toBe(['rating_earned' => null, 'rating_week' => null, 'rating_month' => null])
        ->and(ScoreCredit::query()->sole()->raw_points)->toBe(15)
        ->and(pssDay($learner->id, '2027-02-10')?->practice_raw)->toBe(15)
        ->and(pssDay($learner->id, '2027-02-10')?->week_points)->toBe(0);
})->with([
    'shadow' => ['shadow', '2027-02-01'],
    'live before the start' => ['live', '2027-03-01'],
]);

it('seats the learner in a group of the category of the week after the commit of the first credit of the day, as a word does', function (): void {
    config()->set('leagues.enabled', true);
    $learner = Learner::factory()->create();

    $outcome = pssRecord($learner->id, 13, 9, pssAt('2027-02-10 10:00'), plan: Plan::Pro);

    expect($outcome->firstCreditOfDay)->toBeTrue()
        ->and(LeagueMember::query()->where('learner_id', $learner->id)->count())->toBe(1)
        ->and(LeagueGroup::query()->sole()->category)->toBe('pro');

    // The next session of the day seats nobody again.
    pssRecord($learner->id, 14, 9, pssAt('2027-02-10 11:00'), plan: Plan::Pro);
    expect(LeagueMember::query()->count())->toBe(1);
});

it('asks the plan only for the first credit of a rating day', function (): void {
    $learner = Learner::factory()->create();
    $calls = 0;
    $plan = function () use (&$calls): Plan {
        $calls++;

        return Plan::Free;
    };

    pssRecord($learner->id, 21, 5, pssAt('2027-02-10 10:00'), plan: $plan);
    pssRecord($learner->id, 22, 5, pssAt('2027-02-10 11:00'), plan: $plan);
    pssRecord($learner->id, 23, 0, pssAt('2027-02-10 12:00'), plan: $plan);

    expect($calls)->toBe(1);
});

it('adds exactly the budgeted statements: 8 for the first credit of a week and a month, 5 for the first of a day, 3 on a day that has its row', function (): void {
    $learner = Learner::factory()->create()->id;
    $monday = pssAt('2027-02-08 09:00');

    $first = pssStatements($learner, 1, 10, $monday);
    expect($first)->toHaveCount(8)
        ->and(QueryLog::matching($first, '/insert .*["`]learner_score_periods["`]/'))->toHaveCount(2)
        ->and(QueryLog::matching($first, '/["`]learner_lexemes["`]/'))->toBe([]);

    expect(pssStatements($learner, 2, 10, $monday->addMinute()))->toHaveCount(3)
        ->and(pssStatements($learner, 3, 10, $monday->addMinutes(2)))->toHaveCount(3)
        ->and(pssStatements($learner, 4, 10, $monday->addMinutes(3)))->toHaveCount(3) // the fourth: journaled with 0, the day row still written
        ->and(pssStatements($learner, 4, 10, $monday->addMinutes(4)))->toHaveCount(2); // settled already: the lock and the refused insert

    $tuesday = pssStatements($learner, 5, 10, pssAt('2027-02-09 09:00'));
    expect($tuesday)->toHaveCount(5)
        ->and(QueryLog::matching($tuesday, '/["`]learner_score_periods["`]/'))->toHaveCount(1);
});
