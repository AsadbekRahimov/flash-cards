<?php

declare(strict_types=1);

/*
 * The rating points at the finish of a practice session over HTTP (docs/44 §2.2, §3.2; task T3): the three finishing points of
 * PracticeSessionService - the last answer (`completed`), the clock of a timed game (`time_over`, lazily on a read) and `finish()`
 * (`expired`, `replaced`) - settle the session once, in the same transaction, and the summary carries the `rating` block from the
 * `rating_*` columns (no read of the journal). What is paid: the first-try right elements (a typo counts; a wrong one, a skip, a pair
 * matched after a mismatch do not), 20 a session at most, the first three sessions of the rating day; a retry of the mistakes, a session
 * dropped before its end, the points off - nothing. The statement budget of the finishing answer in `live`.
 */

use App\Domain\Practice\Enums\PracticeMode;
use App\Models\Course;
use App\Models\Learner;
use App\Models\LearnerScoreDay;
use App\Models\Lesson;
use App\Models\PracticeItem;
use App\Models\PracticeSession;
use App\Models\ScoreCredit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\Practice\PairsTimedKit;
use Tests\Support\Practice\PracticeKit;
use Tests\Support\QueryLog;

uses(RefreshDatabase::class);

const PSC_T0 = '2026-11-18 05:00:00'; // Wednesday 10:00 in Tashkent

beforeEach(function (): void {
    CarbonImmutable::setTestNow(PSC_T0);
    PracticeKit::openAccess();
    config([
        'leagues.timezone' => 'Asia/Tashkent',
        'leagues.scoring.mode' => 'live',
        'leagues.scoring.practice_enabled' => true,
        'leagues.scoring.versions.2.starts_on' => '2026-11-01',
        'leagues.enabled' => false,
    ]);
});

afterEach(fn () => CarbonImmutable::setTestNow());

/** @param array<string, mixed> $body */
function pscCall(Learner $learner, string $method, string $uri, array $body = []): TestResponse
{
    PracticeKit::resetLimiters($learner);

    return test()->withHeaders(PracticeKit::headers($learner))->json($method, "/api/twa/practice/{$uri}", $body);
}

/** @return array{0: Learner, 1: Course, 2: Lesson} a learner with eight review words and a fake collocation of five tasks */
function pscWorld(): array
{
    [$course, $lesson] = PracticeKit::course();
    $learner = Learner::factory()->create(['timezone' => 'Asia/Tashkent']);
    PracticeKit::words($lesson, 8, $learner, state: 'review');
    PracticeKit::fake(PracticeMode::Collocation, candidates: 5);

    return [$learner, $course, $lesson];
}

/** @return array<string, mixed> the session as the client sees it */
function pscOpen(Learner $learner, string $course, array $extra = []): array
{
    return pscCall($learner, 'POST', 'sessions', ['mode' => 'collocation', 'course' => $course, ...$extra])->assertCreated()->json();
}

/**
 * Answers the current element of a fake session: `right` → the expected text, `typo` → "almost", `wrong` → nonsense, `skip`.
 *
 * @param  array<string, mixed>  $session
 * @return array<string, mixed>
 */
function pscAnswer(Learner $learner, array $session, string $how): array
{
    $k = (int) preg_replace('/\D/', '', (string) $session['current']['prompt']);
    $answer = match ($how) {
        'right' => ['text' => "answer {$k}"],
        'typo' => ['text' => 'almost'],
        'wrong' => ['text' => 'nonsense'],
        default => ['skip' => true],
    };

    return pscCall($learner, 'POST', "sessions/{$session['id']}/answer", [
        'request_id' => (string) Str::uuid(), 'element_id' => $session['current']['id'], 'answer' => $answer,
    ])->assertOk()->json('session');
}

/** Plays a fake session of five to its end with the given answers. @return array<string, mixed> the finished session */
function pscPlay(Learner $learner, array $session, array $hows = ['right', 'right', 'right', 'right', 'right']): array
{
    foreach ($hows as $how) {
        $session = pscAnswer($learner, $session, $how);
    }
    expect($session['status'])->toBe('finished');

    return $session;
}

function pscDay(Learner $learner, string $day = '2026-11-18'): ?LearnerScoreDay
{
    return LearnerScoreDay::query()->where('learner_id', $learner->id)->whereDate('rating_day', $day)->first();
}

it('pays the first-try right elements of a completed session - a typo counts, a wrong one, a skip do not - and shows them in the summary', function (): void {
    [$learner, $course] = pscWorld();

    $session = pscPlay($learner, pscOpen($learner, $course->slug), ['right', 'typo', 'wrong', 'skip', 'right']);

    expect($session['summary']['rating'])->toBe(['earned' => 3, 'week' => 3, 'month' => 3, 'reason' => 'credited'])
        ->and($session['summary']['correct_first'])->toBe(2);

    $row = PracticeSession::query()->findOrFail($session['id']);
    expect([$row->rating_earned, $row->rating_week, $row->rating_month])->toBe([3, 3, 3]);

    $credit = ScoreCredit::query()->sole();
    expect($credit->source->value)->toBe('practice')
        ->and($credit->source_id)->toBe((int) $session['id'])
        ->and($credit->raw_points)->toBe(3)
        ->and($credit->week_points)->toBe(3)
        ->and(pscDay($learner)?->week_points)->toBe(3)
        ->and(pscDay($learner)?->week_practice_sessions)->toBe(1);

    // The summary read later says the same, without the journal.
    $later = QueryLog::during(fn () => pscCall($learner, 'GET', "sessions/{$session['id']}")->assertOk()->assertJsonPath('summary.rating.earned', 3));
    expect(QueryLog::matching($later, '/["`]score_credits["`]|["`]learner_score_days["`]/'))->toBe([]);
});

it('pays the first three sessions of the day that earned anything: the fourth is journaled with 0 and says so', function (): void {
    [$learner, $course] = pscWorld();

    $ratings = [];
    foreach (range(1, 4) as $i) {
        $ratings[] = pscPlay($learner, pscOpen($learner, $course->slug))['summary']['rating'];
    }

    expect(array_column($ratings, 'reason'))->toBe(['credited', 'credited', 'credited', 'limit'])
        ->and(array_column($ratings, 'week'))->toBe([5, 5, 5, 0])
        ->and(ScoreCredit::query()->count())->toBe(4)
        ->and(pscDay($learner)?->week_practice)->toBe(15)
        ->and(pscDay($learner)?->week_practice_sessions)->toBe(3)
        ->and(pscDay($learner)?->practice_count)->toBe(4);
});

it('pays nothing for a session that earned nothing, and takes no slot for it', function (): void {
    [$learner, $course] = pscWorld();

    $session = pscPlay($learner, pscOpen($learner, $course->slug), ['skip', 'wrong', 'skip', 'skip', 'wrong']);

    expect($session['summary']['rating'])->toBe(['earned' => 0, 'week' => null, 'month' => null, 'reason' => 'nothing'])
        ->and(ScoreCredit::query()->count())->toBe(0)
        ->and(LearnerScoreDay::query()->count())->toBe(0);
});

it('pays nothing for a retry of the mistakes, whatever it earned', function (): void {
    [$course, $lesson] = PracticeKit::course();
    $learner = Learner::factory()->create(['timezone' => 'Asia/Tashkent']);
    $words = PracticeKit::words($lesson, 3, $learner, state: 'review');
    foreach (range(1, 5) as $n) {
        PracticeItem::factory()->sentence()->published()->forLesson($lesson)->targeting($words)->create();
    }
    // The real sentence mode, played with skips: every task is a mistake, so the retry is offered.
    $source = pscOpen($learner, $course->slug, ['mode' => 'sentence', 'lesson_id' => $lesson->id]);
    for ($i = 0; $source['status'] === 'active' && $i < 10; $i++) {
        $source = pscCall($learner, 'POST', "sessions/{$source['id']}/answer", ['request_id' => (string) Str::uuid(), 'element_id' => $source['current']['id'], 'answer' => ['skip' => true]])->assertOk()->json('session');
    }
    expect($source['summary']['retry_available'])->toBeTrue()
        ->and($source['summary']['rating']['reason'])->toBe('nothing');

    $retry = pscOpen($learner, $course->slug, ['mode' => 'sentence', 'retry_of' => $source['id'], 'source' => 'retry']);
    for ($i = 0; $retry['status'] === 'active' && $i < 10; $i++) {
        $retry = pscCall($learner, 'POST', "sessions/{$retry['id']}/answer", ['request_id' => (string) Str::uuid(), 'element_id' => $retry['current']['id'], 'answer' => ['skip' => true]])->assertOk()->json('session');
    }

    expect($retry['summary']['rating']['reason'])->toBe('unpaid')
        ->and(ScoreCredit::query()->count())->toBe(0);
});

it('pays nothing for a session dropped before its end: replaced by a new one, or expired by the scheduler', function (): void {
    [$learner, $course] = pscWorld();

    // Three right answers, then a new session over it.
    $dropped = pscOpen($learner, $course->slug);
    foreach (['right', 'right', 'right'] as $how) {
        $dropped = pscAnswer($learner, $dropped, $how);
    }
    pscOpen($learner, $course->slug, ['replace_active' => true]);
    $row = PracticeSession::query()->findOrFail($dropped['id']);
    expect($row->finish_reason?->value)->toBe('replaced')
        ->and([$row->rating_earned, $row->rating_week, $row->rating_month])->toBe([3, null, null])
        ->and(pscCall($learner, 'GET', "sessions/{$dropped['id']}")->json('summary.rating'))->toBe(['earned' => 3, 'week' => null, 'month' => null, 'reason' => 'unpaid']);

    // The active one, two right answers, forgotten: the scheduler closes it a day later.
    $active = PracticeSession::query()->where('learner_id', $learner->id)->where('status', 'active')->sole();
    $view = pscCall($learner, 'GET', "sessions/{$active->id}")->json();
    $view = pscAnswer($learner, $view, 'right');
    pscAnswer($learner, $view, 'right');
    PracticeSession::query()->whereKey($active->id)->update(['expires_at' => CarbonImmutable::now()->subMinute()]);
    test()->artisan('practice:close-expired')->assertSuccessful();

    $expired = PracticeSession::query()->findOrFail($active->id);
    expect($expired->finish_reason?->value)->toBe('expired')
        ->and($expired->rating_earned)->toBeNull() // the scheduler's conditional UPDATE settles nothing: never paid, never read
        ->and(pscCall($learner, 'GET', "sessions/{$active->id}")->json('summary.rating'))->toBeNull()
        ->and(ScoreCredit::query()->count())->toBe(0)
        ->and(LearnerScoreDay::query()->count())->toBe(0);
});

it('pays a timed game at its clock: the pairs matched at the first try, settled once when the game is read after the deadline', function (): void {
    [$learner, $course] = PairsTimedKit::world(8);
    $learner->forceFill(['timezone' => 'Asia/Tashkent'])->save();
    $id = (int) pscCall($learner, 'POST', 'sessions', ['mode' => 'pairs_timed', 'course' => $course->slug])->assertCreated()->json('id');
    $session = pscCall($learner, 'POST', "sessions/{$id}/start")->assertOk()->json();
    $table = collect(PracticeSession::query()->findOrFail($id)->snapshot['elements'])->firstWhere('id', $session['current']['id'])['pairs'];
    $lefts = array_column($session['current']['left'], 'id');
    $match = fn (string $left, string $right) => pscCall($learner, 'POST', "sessions/{$id}/answer", [
        'request_id' => (string) Str::uuid(), 'element_id' => $session['current']['id'], 'answer' => ['left_id' => $left, 'right_id' => $right],
    ])->assertOk();

    // Two right at the first try, one wrong then right (not a first try), one more right: score 4, earned 3.
    $match($lefts[0], $table[$lefts[0]]);
    $match($lefts[1], $table[$lefts[1]]);
    $match($lefts[2], $table[$lefts[3]]);
    $match($lefts[2], $table[$lefts[2]]);
    $match($lefts[3], $table[$lefts[3]]);

    CarbonImmutable::setTestNow(CarbonImmutable::parse(PSC_T0)->addSeconds(90));
    $summary = pscCall($learner, 'GET', "sessions/{$id}")->assertOk()->json('summary');

    expect($summary['finish_reason'])->toBe('time_over')
        ->and($summary['score'])->toBe(4)
        ->and($summary['rating'])->toBe(['earned' => 3, 'week' => 3, 'month' => 3, 'reason' => 'credited'])
        ->and(ScoreCredit::query()->where('source_id', $id)->sole()->raw_points)->toBe(3)
        ->and(pscDay($learner)?->week_practice)->toBe(3);

    // A second read, a late answer: the game is over, nothing is settled twice.
    pscCall($learner, 'GET', "sessions/{$id}")->assertOk();
    pscCall($learner, 'POST', "sessions/{$id}/answer", ['request_id' => (string) Str::uuid(), 'element_id' => $session['current']['id'], 'answer' => ['left_id' => $lefts[0], 'right_id' => $table[$lefts[0]]]])->assertStatus(410);
    expect(ScoreCredit::query()->count())->toBe(1)
        ->and(pscDay($learner)?->week_practice)->toBe(3);
});

it('shows no rating block while the points must not be shown - shadow, live before the start - though the credit is journaled', function (string $mode, string $startsOn): void {
    config(['leagues.scoring.mode' => $mode, 'leagues.scoring.versions.2.starts_on' => $startsOn]);
    [$learner, $course] = pscWorld();

    $session = pscPlay($learner, pscOpen($learner, $course->slug), ['right', 'typo', 'wrong', 'skip', 'right']);

    $row = PracticeSession::query()->findOrFail($session['id']);
    expect($session['summary']['rating'])->toBeNull()
        ->and([$row->rating_earned, $row->rating_week, $row->rating_month])->toBe([null, null, null])
        ->and(pscCall($learner, 'GET', "sessions/{$session['id']}")->json('summary.rating'))->toBeNull()
        // recorded for the calibration / the start to come, counted by nobody
        ->and(ScoreCredit::query()->where('source', 'practice')->sole()->raw_points)->toBe(3)
        ->and(ScoreCredit::query()->sole()->week_points)->toBe(0)
        ->and(pscDay($learner)?->practice_raw)->toBe(3)
        ->and(pscDay($learner)?->week_points)->toBe(0);
})->with(['shadow' => ['shadow', '2026-11-01'], 'live before the start' => ['live', '2026-12-07']]);

it('shows no rating block with the points off or the practice switched off, and writes nothing', function (string $mode, bool $practice): void {
    config(['leagues.scoring.mode' => $mode, 'leagues.scoring.practice_enabled' => $practice]);
    [$learner, $course] = pscWorld();

    $session = pscPlay($learner, pscOpen($learner, $course->slug));

    expect($session['summary']['rating'])->toBeNull()
        ->and(PracticeSession::query()->findOrFail($session['id'])->rating_earned)->toBeNull()
        ->and(ScoreCredit::query()->count())->toBe(0)
        ->and(LearnerScoreDay::query()->count())->toBe(0);
})->with(['off' => ['off', true], 'practice switched off' => ['live', false]]);

it('adds to the finishing answer 3 statements on a day that has its row, 8 (+1 for the plan on a cold cache) on the first credit of a week and a month, none with the points off', function (): void {
    [$learner, $course] = pscWorld();
    $finishing = function () use ($learner, $course): array {
        $session = pscOpen($learner, $course->slug);
        foreach (['right', 'right', 'right', 'right'] as $how) {
            $session = pscAnswer($learner, $session, $how);
        }

        return QueryLog::during(fn () => pscAnswer($learner, $session, 'right'));
    };

    config(['leagues.scoring.mode' => 'off']);
    $off = $finishing();
    config(['leagues.scoring.mode' => 'live']);
    $first = $finishing();  // the first credit of the week and the month of the learner
    $next = $finishing();   // the day has its row

    $score = '/["`](learner_score_days|learner_score_periods|score_credits|league_weeks|league_months)["`]/';
    expect(QueryLog::matching($off, $score))->toBe([])
        ->and(QueryLog::matching($first, $score))->toHaveCount(8)
        // The first credit of a rating day asks the plan: the entitlement is cached, a cold cache reads the subscription once.
        ->and(count($first))->toBeGreaterThanOrEqual(count($off) + 8)->toBeLessThanOrEqual(count($off) + 9)
        ->and(QueryLog::matching($next, $score))->toHaveCount(3)
        ->and(count($next))->toBe(count($off) + 3);
});
