<?php

declare(strict_types=1);

/*
 * The word points of one answer (docs/28, docs/32 §3.2–§3.4, docs/44 §2; task S4 amended by T2): WordScoreService through its contract,
 * inside a transaction as the answer calls it. The matrix: a card still being learnt (`new` / `learning`) is introductory for every
 * source but the review of the lesson - nothing written, the attempt open; the new word is paid by the review of the lesson only, once in
 * a learner's history; any other first right answer confirms the lexeme silently and pays a due repetition, never "new"; a repetition by
 * the scheduled due (on time, long, early, pulled, paid for already, studied the same day); a failed / assisted / revealed / unchecked
 * answer closes the attempt of the rating day; the slots and the day cap of Free and Pro, the remainder under the cap, two counts with
 * different categories; the rating day of Tashkent across midnight; a plan change inside a period; off / shadow / live before the start;
 * the game switch; the long marks. The races are in WordScoreRaceTest (PostgreSQL), the statement budget in WordScoreQueryBudgetTest.
 */

use App\Domain\Billing\Enums\Plan;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScoreKind;
use App\Domain\Engagement\Enums\ScoreSource;
use App\Domain\Learning\Contracts\AnswerScoreRecorder;
use App\Domain\Learning\DTO\CardStateBefore;
use App\Domain\Learning\DTO\ScoredAnswer;
use App\Domain\Learning\DTO\WordScoreOutcome;
use App\Domain\Learning\Enums\AnswerVerdict;
use App\Domain\Learning\Enums\RepetitionState;
use App\Domain\Learning\Enums\WordScoreReason;
use App\Models\Learner;
use App\Models\LearnerLexeme;
use App\Models\LearnerScoreDay;
use App\Models\LearnerScorePeriod;
use App\Models\Lexeme;
use App\Models\ScoreCredit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('leagues.timezone', 'Asia/Tashkent');
    config()->set('leagues.scoring.mode', 'live');
    config()->set('leagues.scoring.game_enabled', true);
    config()->set('leagues.scoring.versions.2.starts_on', '2027-02-01');
});

/** A moment of the given Tashkent date and time. */
function wssAt(string $local): CarbonImmutable
{
    return CarbonImmutable::parse($local, 'Asia/Tashkent')->utc();
}

/** A day-based card whose last pass was `$daysAgo` days (and an hour) before `$now`, with the interval `$interval`. */
function wssCard(CarbonImmutable $now, int $interval, ?float $daysAgo = null): CardStateBefore
{
    $daysAgo ??= (float) $interval;

    return new CardStateBefore(RepetitionState::Review, $interval, $now->subMinutes((int) round($daysAgo * 1440) + 60));
}

/** A card still being learnt: met (`new`) or in its minute steps (`learning`). */
function wssLearning(RepetitionState $state = RepetitionState::Learning): CardStateBefore
{
    return new CardStateBefore($state, 0, $state === RepetitionState::New ? null : CarbonImmutable::now()->subMinutes(5));
}

function wssRecord(
    int $learnerId,
    ?int $lexemeId,
    AnswerVerdict $verdict,
    CarbonImmutable $now,
    CardStateBefore|Closure|null $before = null,
    Plan|Closure $plan = Plan::Free,
    ScoreSource $source = ScoreSource::Training,
    int $wordId = 1,
    int $sourceId = 7,
): WordScoreOutcome {
    return DB::transaction(fn (): WordScoreOutcome => app(AnswerScoreRecorder::class)->record(
        new ScoredAnswer($learnerId, $lexemeId, $wordId, $source, $sourceId, $verdict, $before, $plan, $now),
    ));
}

/** The right first serve of a word in the review of its lesson: the one answer that pays a new word (docs/44 §2.2). */
function wssNew(int $learnerId, int $lexemeId, CarbonImmutable $now, Plan|Closure $plan = Plan::Free, int $wordId = 1, int $sourceId = 7): WordScoreOutcome
{
    return wssRecord($learnerId, $lexemeId, AnswerVerdict::Passed, $now, wssCard($now, 1, 0.01), $plan, ScoreSource::LessonReview, $wordId, $sourceId);
}

/** @return list<int> `$count` fresh lexeme ids */
function wssLexemes(int $count): array
{
    return Lexeme::factory()->count($count)->create()->modelKeys();
}

function wssDay(int $learnerId, string $day): ?LearnerScoreDay
{
    return LearnerScoreDay::query()->where('learner_id', $learnerId)->whereDate('rating_day', $day)->first();
}

function wssLexeme(int $learnerId, int $lexemeId): ?LearnerLexeme
{
    return LearnerLexeme::query()->where('learner_id', $learnerId)->where('lexeme_id', $lexemeId)->first();
}

it('records nothing with the word points off, without a lexeme or at the first meeting of a new card', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');

    config()->set('leagues.scoring.mode', 'off');
    expect(wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now)->reason)->toBe(WordScoreReason::Off);

    config()->set('leagues.scoring.mode', 'live');
    expect(wssRecord($learner->id, null, AnswerVerdict::Passed, $now)->reason)->toBe(WordScoreReason::NoCatalog)
        ->and(wssRecord($learner->id, $lexeme, AnswerVerdict::Introductory, $now)->reason)->toBe(WordScoreReason::Introductory)
        ->and(LearnerLexeme::query()->count())->toBe(0)
        ->and(LearnerScoreDay::query()->count())->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(0);

    // The meeting left the attempt open: the review of the lesson the same day pays the new word.
    $outcome = wssNew($learner->id, $lexeme, $now->addMinutes(2));
    expect($outcome->reason)->toBe(WordScoreReason::Credited)
        ->and($outcome->kind)->toBe(ScoreKind::New)
        ->and($outcome->weekAdded)->toBe(2)
        ->and($outcome->monthAdded)->toBe(2);
});

it('treats every answer on a card still being learnt as introductory, whatever the exercise, the verdict and the source: a lesson pays nothing and closes nothing', function (RepetitionState $state, AnswerVerdict $verdict, ScoreSource $source): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 09:00');

    // The meeting, the checked pick of the minute steps (right or wrong), the pretest, the same card in the game: nothing is written.
    $outcome = wssRecord($learner->id, $lexeme, $verdict, $now, wssLearning($state), source: $source);
    expect($outcome->reason)->toBe(WordScoreReason::Introductory)
        ->and($outcome->toApi())->toMatchArray(['kind' => null, 'reason' => 'introductory', 'week' => 0])
        ->and(LearnerLexeme::query()->count())->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(0);

    // The attempt of the day is open: the review of the lesson in the afternoon pays the new word (docs/44 §2.2).
    expect(wssNew($learner->id, $lexeme, $now->addHours(5))->kind)->toBe(ScoreKind::New);
})->with([
    'the pick of the steps, right, in the lesson' => [RepetitionState::Learning, AnswerVerdict::Passed, ScoreSource::Training],
    'the pick of the steps, wrong, in the lesson' => [RepetitionState::Learning, AnswerVerdict::Failed, ScoreSource::Training],
    'the pretest "I know it" of a new card' => [RepetitionState::New, AnswerVerdict::Passed, ScoreSource::Training],
    'a wrong pick in the group lesson' => [RepetitionState::Learning, AnswerVerdict::Failed, ScoreSource::GroupLesson],
    'the card met today, right in the game' => [RepetitionState::Learning, AnswerVerdict::Passed, ScoreSource::Game],
    'the card met today, wrong in the game' => [RepetitionState::Learning, AnswerVerdict::Failed, ScoreSource::Game],
    'a hint in the game on a card in its steps' => [RepetitionState::Learning, AnswerVerdict::Assisted, ScoreSource::Game],
]);

it('pays the new word in the review of the lesson only: once in the learner\'s history, two copies of the lexeme, two days', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $day1 = wssAt('2027-02-10 12:00');

    $first = wssNew($learner->id, $lexeme, $day1, wordId: 11);
    $copy = wssNew($learner->id, $lexeme, $day1->addMinutes(5), wordId: 22);

    expect($first->kind)->toBe(ScoreKind::New)
        ->and($first->base)->toBe(2)
        ->and($first->firstCreditOfWeek)->toBeTrue()
        ->and($first->visible)->toBeTrue()
        ->and($copy->reason)->toBe(WordScoreReason::AlreadyToday);

    $row = wssLexeme($learner->id, $lexeme);
    expect($row?->confirmed_on?->toDateString())->toBe('2027-02-10')
        ->and($row?->confirmed_source)->toBe('lesson_review')
        ->and($row?->last_attempt_on?->toDateString())->toBe('2027-02-10');

    // Next day the second copy is still in its minute steps: introductory, nothing written.
    $next = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $day1->addDay(), wssLearning(), wordId: 22);
    expect($next->reason)->toBe(WordScoreReason::Introductory)
        ->and(ScoreCredit::query()->count())->toBe(1);

    // A review of another lesson with the same spelling a week later: confirmed already, not due - nothing.
    $again = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $day1->addDays(7), wssCard($day1->addDays(7), 1, 0.01), source: ScoreSource::LessonReview, wordId: 33);
    expect($again->reason)->toBe(WordScoreReason::Early)
        ->and(ScoreCredit::query()->count())->toBe(1);

    $credit = ScoreCredit::query()->sole();
    expect($credit->kind)->toBe(ScoreKind::New)
        ->and($credit->word_id)->toBe(11)
        ->and($credit->source)->toBe(ScoreSource::LessonReview)
        ->and($credit->source_id)->toBe(7)
        ->and($credit->raw_points)->toBeNull()
        ->and($credit->rating_day->toDateString())->toBe('2027-02-10')
        ->and($credit->week_points)->toBe(2)
        ->and($credit->month_points)->toBe(2);

    $day = wssDay($learner->id, '2027-02-10');
    expect($day?->week_category)->toBe(ScoreCategory::Free)
        ->and($day?->week_version)->toBe(2)
        ->and($day?->week_starts_on->toDateString())->toBe('2027-02-08')
        ->and($day?->month_starts_on->toDateString())->toBe('2027-02-01')
        ->and($day?->raw_points)->toBe(2)
        ->and($day?->new_count)->toBe(1)
        ->and($day?->week_new)->toBe(1)
        ->and($day?->month_new)->toBe(1)
        ->and($day?->week_points)->toBe(2)
        ->and($day?->week_practice)->toBe(0)
        ->and(LearnerScorePeriod::query()->count())->toBe(2);
});

it('leaves a lexeme never confirmed alone while its card pays no repetition: nothing written, the attempt open - the review of the lesson still pays the new word', function (ScoreSource $source, AnswerVerdict $verdict): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');

    // The word left the steps of the lesson an hour ago (review, interval 1, due tomorrow): met in the game or pulled into the daily
    // review the same day, right or wrong - the word is not in play (review finding 3).
    $outcome = wssRecord($learner->id, $lexeme, $verdict, $now, wssCard($now, 1, 0.04), source: $source);

    expect($outcome->reason)->toBe(WordScoreReason::Early)
        ->and($outcome->kind)->toBeNull()
        ->and(LearnerLexeme::query()->count())->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(0)
        ->and(LearnerScoreDay::query()->count())->toBe(0);

    // The review of the lesson in the afternoon: the new word, as if nothing had happened.
    expect(wssNew($learner->id, $lexeme, $now->addHours(3))->kind)->toBe(ScoreKind::New);

    // The same on a lexeme row that exists (closed yesterday by a wrong first serve elsewhere? no - by a due miss): the row is not touched.
    [$other] = wssLexemes(1);
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $other, 'confirmed_on' => null, 'last_attempt_on' => '2027-02-09']);
    expect(wssRecord($learner->id, $other, $verdict, $now, wssCard($now, 1, 0.04), source: $source)->reason)->toBe(WordScoreReason::Early)
        ->and(wssLexeme($learner->id, $other)?->last_attempt_on?->toDateString())->toBe('2027-02-09')
        ->and(wssLexeme($learner->id, $other)?->confirmed_on)->toBeNull()
        ->and(wssNew($learner->id, $other, $now->addHours(3))->kind)->toBe(ScoreKind::New);
})->with([
    'right in the game' => [ScoreSource::Game, AnswerVerdict::Passed],
    'wrong in the game' => [ScoreSource::Game, AnswerVerdict::Failed],
    'a hint in the game' => [ScoreSource::Game, AnswerVerdict::Assisted],
    'right in the daily review (pulled)' => [ScoreSource::Training, AnswerVerdict::Passed],
    'wrong in the daily review (pulled)' => [ScoreSource::Training, AnswerVerdict::Failed],
    'the flash of the group lesson' => [ScoreSource::GroupLesson, AnswerVerdict::Revealed],
]);

it('confirms a lexeme silently only on a paid repetition; a wrong answer on a due card closes the day as for any word', function (): void {
    $learner = Learner::factory()->create();
    [$right, $wrong] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');

    expect(wssRecord($learner->id, $right, AnswerVerdict::Passed, $now, wssCard($now, 3))->kind)->toBe(ScoreKind::Review)
        ->and(wssLexeme($learner->id, $right)?->confirmed_source)->toBe('training')
        ->and(wssRecord($learner->id, $wrong, AnswerVerdict::Failed, $now, wssCard($now, 3))->reason)->toBe(WordScoreReason::Closed)
        ->and(wssLexeme($learner->id, $wrong)?->confirmed_on)->toBeNull()
        ->and(wssLexeme($learner->id, $wrong)?->last_attempt_on?->toDateString())->toBe('2027-02-10')
        ->and(wssRecord($learner->id, $wrong, AnswerVerdict::Passed, $now->addMinute(), wssCard($now, 3))->reason)->toBe(WordScoreReason::AlreadyToday);

    // A review of a lesson with the same spelling later: the confirmed one is not new any more.
    $later = $now->addDays(10);
    expect(wssRecord($learner->id, $right, AnswerVerdict::Passed, $later, wssCard($later, 1, 0.01), source: ScoreSource::LessonReview)->reason)->toBe(WordScoreReason::Early)
        ->and(ScoreCredit::query()->where('kind', 'new')->count())->toBe(0);
});

it('pays the due repetition of a lexeme it confirms silently: a word that skipped its review earns 3 on its first due, not 2', function (): void {
    $learner = Learner::factory()->create();
    [$training, $game] = wssLexemes(2);
    $now = wssAt('2027-02-11 12:00');

    $review = wssRecord($learner->id, $training, AnswerVerdict::Passed, $now, wssCard($now, 1));
    $long = wssRecord($learner->id, $game, AnswerVerdict::Passed, $now, wssCard($now, 8), source: ScoreSource::Game);

    expect($review->kind)->toBe(ScoreKind::Review)
        ->and($review->weekAdded)->toBe(3)
        ->and($long->kind)->toBe(ScoreKind::Long)
        ->and($long->weekAdded)->toBe(5)
        ->and($long->newLongLexeme)->toBeTrue()
        ->and(wssLexeme($learner->id, $training)?->confirmed_source)->toBe('training')
        ->and(wssLexeme($learner->id, $game)?->confirmed_source)->toBe('game')
        // The very first row of the lexeme carries the marks of its long credit.
        ->and(wssLexeme($learner->id, $game)?->first_long_on?->toDateString())->toBe('2027-02-11')
        ->and(wssLexeme($learner->id, $game)?->long_free_on?->toDateString())->toBe('2027-02-11')
        ->and(wssLexeme($learner->id, $game)?->last_credit_due_at?->toIso8601String())->toBe(wssCard($now, 8)->nominalDue()?->toIso8601String())
        ->and(ScoreCredit::query()->pluck('kind')->map(fn (ScoreKind $k): string => $k->value)->sort()->values()->all())->toBe(['long', 'review'])
        ->and(wssDay($learner->id, '2027-02-11')?->week_points)->toBe(8);

    // The same cycle the next day: paid for already.
    expect(wssRecord($learner->id, $game, AnswerVerdict::Passed, $now->addDay(), wssCard($now, 8))->reason)->toBe(WordScoreReason::SameCycle);
});

it('credits a repetition by the scheduled due: 3 on time, 5 after an interval of a week, 0 before the due', function (int $interval, float $daysAgo, ?ScoreKind $kind, WordScoreReason $reason, int $points): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);

    $outcome = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now, wssCard($now, $interval, $daysAgo));

    expect($outcome->kind)->toBe($kind)
        ->and($outcome->reason)->toBe($reason)
        ->and($outcome->weekAdded)->toBe($points)
        ->and(wssLexeme($learner->id, $lexeme)?->last_attempt_on?->toDateString())->toBe('2027-02-10');
})->with([
    'on time, interval 3' => [3, 3.0, ScoreKind::Review, WordScoreReason::Credited, 3],
    'overdue, interval 3 (no bonus for the delay)' => [3, 9.0, ScoreKind::Review, WordScoreReason::Credited, 3],
    'interval 6' => [6, 6.0, ScoreKind::Review, WordScoreReason::Credited, 3],
    'long, interval 7' => [7, 7.0, ScoreKind::Long, WordScoreReason::Credited, 5],
    'long, interval 30, overdue' => [30, 40.0, ScoreKind::Long, WordScoreReason::Credited, 5],
    'due tomorrow (pulled to now by the game or the round of hard words)' => [7, 6.0, null, WordScoreReason::Early, 0],
]);

it('spends the attempt of a relearning card for nothing: its failure of the day closed it already', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);

    $outcome = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now, new CardStateBefore(RepetitionState::Relearning, 0, $now->subMinutes(10)));

    expect($outcome->reason)->toBe(WordScoreReason::NotDue)
        ->and(wssLexeme($learner->id, $lexeme)?->last_attempt_on?->toDateString())->toBe('2027-02-10')
        ->and(ScoreCredit::query()->count())->toBe(0);
});

it('counts the due with a minute of slack, and never a card studied earlier the same rating day', function (): void {
    $learner = Learner::factory()->create();
    [$slack, $sameDay] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $slack, 'confirmed_on' => '2027-01-20']);
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $sameDay, 'confirmed_on' => '2027-01-20']);

    // Due in 40 seconds: on time.
    $due = new CardStateBefore(RepetitionState::Review, 2, $now->subDays(2)->addSeconds(40));
    expect(wssRecord($learner->id, $slack, AnswerVerdict::Passed, $now, $due)->kind)->toBe(ScoreKind::Review);

    // A review card with interval 0 graded this morning (Tashkent): due, but the same rating day.
    $morning = new CardStateBefore(RepetitionState::Review, 0, wssAt('2027-02-10 08:00'));
    expect(wssRecord($learner->id, $sameDay, AnswerVerdict::Passed, $now, $morning)->reason)->toBe(WordScoreReason::Early);
});

it('pays a scheduled due once: a game credit makes the next training answer of the same cycle worth nothing', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $day1 = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);
    // The game does not move the schedule: the card stands as it was on both days.
    $card = wssCard($day1, 7);

    $game = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $day1, $card, source: ScoreSource::Game);
    $training = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $day1->addDay(), $card);

    expect($game->kind)->toBe(ScoreKind::Long)
        ->and($training->reason)->toBe(WordScoreReason::SameCycle)
        ->and(wssLexeme($learner->id, $lexeme)?->last_credit_due_at?->toIso8601String())->toBe($card->nominalDue()?->toIso8601String());

    // The training moved the schedule (new pass today, interval 16): the next due is a new cycle.
    $later = $day1->addDays(18);
    $moved = new CardStateBefore(RepetitionState::Review, 16, $day1->addDay());
    expect(wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $later, $moved)->kind)->toBe(ScoreKind::Long);
});

it('pays the due cycle with the new word of the lesson\'s review on a due card', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');
    $card = wssCard($now, 3);

    expect(wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now, $card, source: ScoreSource::LessonReview)->kind)->toBe(ScoreKind::New)
        ->and(wssLexeme($learner->id, $lexeme)?->last_credit_due_at?->toIso8601String())->toBe($card->nominalDue()?->toIso8601String())
        ->and(wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now->addDay(), $card)->reason)->toBe(WordScoreReason::SameCycle);
});

it('closes the attempt of the rating day with a failed, assisted, revealed or unchecked answer', function (AnswerVerdict $verdict): void {
    $learner = Learner::factory()->create();
    [$fresh, $known] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $known, 'confirmed_on' => '2027-01-20']);

    // `$fresh`: the first serve of a word in the review of its lesson goes wrong - no new word today, nor ever (owner's decision О4): the
    // lexeme is settled as `lesson_fail`.
    expect(wssRecord($learner->id, $fresh, $verdict, $now, wssCard($now, 1, 0.01), source: ScoreSource::LessonReview)->reason)->toBe(WordScoreReason::Closed)
        ->and(wssRecord($learner->id, $known, $verdict, $now, wssCard($now, 7))->reason)->toBe(WordScoreReason::Closed)
        ->and(wssNew($learner->id, $fresh, $now->addMinute())->reason)->toBe(WordScoreReason::AlreadyToday)
        ->and(wssRecord($learner->id, $known, AnswerVerdict::Passed, $now->addMinute(), wssCard($now, 7))->reason)->toBe(WordScoreReason::AlreadyToday)
        ->and(LearnerScoreDay::query()->count())->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(0)
        ->and(wssLexeme($learner->id, $fresh)?->confirmed_on?->toDateString())->toBe('2027-02-10')
        ->and(wssLexeme($learner->id, $fresh)?->confirmed_source)->toBe('lesson_fail');

    // After the league midnight (the learner's own day may still be the same: another round of the review) - not new any more (review
    // finding 6): a checked answer on a word not due, the attempt of the 11th spent.
    expect(wssRecord($learner->id, $fresh, AnswerVerdict::Passed, wssAt('2027-02-11 00:30'), wssCard(wssAt('2027-02-11 00:30'), 1, 0.5), source: ScoreSource::LessonReview)->reason)->toBe(WordScoreReason::Early)
        ->and(ScoreCredit::query()->count())->toBe(0);

    // The rating day after, the word is due (interval 1) and pays a repetition, not a new word (О4: never).
    $later = $now->addDays(2);
    $tomorrow = wssRecord($learner->id, $fresh, AnswerVerdict::Passed, $later, wssCard($later, 1));
    expect($tomorrow->kind)->toBe(ScoreKind::Review)
        ->and(wssLexeme($learner->id, $fresh)?->confirmed_source)->toBe('lesson_fail');
})->with([AnswerVerdict::Failed, AnswerVerdict::Assisted, AnswerVerdict::Revealed, AnswerVerdict::NotChecked]);

it('spends the slots of Free: the 21st new word and the 21st repetition of a day are credited with 0 and keep the slot at the limit', function (): void {
    $learner = Learner::factory()->create();
    $lexemes = wssLexemes(42);
    $now = wssAt('2027-02-10 09:00');

    foreach (array_slice($lexemes, 0, 21) as $i => $lexeme) {
        $outcome = wssNew($learner->id, $lexeme, $now->addMinutes($i));
    }
    expect($outcome->reason)->toBe(WordScoreReason::Capped)
        ->and($outcome->kind)->toBe(ScoreKind::New)
        ->and($outcome->weekAdded)->toBe(0)
        ->and($outcome->week?->newUsed)->toBe(20)
        ->and($outcome->week?->newLimit)->toBe(20);

    // The repetitions have their own 20 slots.
    foreach (array_slice($lexemes, 21, 21) as $i => $lexeme) {
        LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);
        $outcome = wssRecord($learner->id, $lexeme, AnswerVerdict::Passed, $now->addHour()->addMinutes($i), wssCard($now, 3));
        if ($i === 0) {
            expect($outcome->weekAdded)->toBe(3);
        }
    }
    expect($outcome->reason)->toBe(WordScoreReason::Capped);

    $day = wssDay($learner->id, '2027-02-10');
    expect($day?->week_new)->toBe(20)
        ->and($day?->week_review)->toBe(20)
        ->and($day?->week_points)->toBe(20 * 2 + 20 * 3)
        ->and($day?->week_capped_at)->not->toBeNull() // 100 = the cap of Free
        ->and($day?->new_count)->toBe(21)
        ->and($day?->review_count)->toBe(21)
        ->and($day?->raw_points)->toBe(21 * 2 + 21 * 3)
        ->and(ScoreCredit::query()->count())->toBe(42)
        ->and(ScoreCredit::query()->where('week_points', 0)->count())->toBe(2);
});

it('gives the remainder under the day cap: 98 of 100 and a long repetition give 2, then 0 with the slot still spent', function (): void {
    $learner = Learner::factory()->create();
    [$opener, $long, $after] = wssLexemes(3);
    $now = wssAt('2027-02-10 09:00');

    wssNew($learner->id, $opener, $now); // creates the day: 2 points
    LearnerScoreDay::query()->where('learner_id', $learner->id)->update(['week_points' => 98, 'month_points' => 98]);
    foreach ([$long, $after] as $lexeme) {
        LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);
    }

    $two = wssRecord($learner->id, $long, AnswerVerdict::Passed, $now->addMinute(), wssCard($now, 10));
    $zero = wssRecord($learner->id, $after, AnswerVerdict::Passed, $now->addMinutes(2), wssCard($now, 10));

    expect($two->kind)->toBe(ScoreKind::Long)
        ->and($two->base)->toBe(5)
        ->and($two->weekAdded)->toBe(2)
        ->and($two->monthAdded)->toBe(2)
        ->and($two->reason)->toBe(WordScoreReason::Credited)
        ->and($zero->weekAdded)->toBe(0)
        ->and($zero->reason)->toBe(WordScoreReason::Capped);

    $day = wssDay($learner->id, '2027-02-10');
    expect($day?->week_points)->toBe(100)
        ->and($day?->week_review)->toBe(2)
        ->and($day?->week_long)->toBe(1) // only the long repetition that added points
        ->and($day?->long_count)->toBe(2)
        ->and($day?->week_capped_at?->toIso8601String())->toBe($now->addMinute()->toIso8601String())
        ->and($day?->month_capped_at)->not->toBeNull();

    // The long marks follow the month: the lexeme that added points has them, the one cut to 0 does not.
    expect(wssLexeme($learner->id, $long)?->long_free_on?->toDateString())->toBe('2027-02-10')
        ->and(wssLexeme($learner->id, $long)?->first_long_on?->toDateString())->toBe('2027-02-10')
        ->and($two->newLongLexeme)->toBeTrue()
        ->and(wssLexeme($learner->id, $after)?->first_long_on)->toBeNull();
});

it('bounds the word points by the cap alone: the practice points of the day sit on top of it', function (): void {
    $learner = Learner::factory()->create();
    [$opener, $long] = wssLexemes(2);
    $now = wssAt('2027-02-10 09:00');

    wssNew($learner->id, $opener, $now); // the day: 2 word points
    // Three paid practice sessions of 20 (T3 writes them this way): 60 practice points, 98 word points.
    LearnerScoreDay::query()->where('learner_id', $learner->id)->update([
        'week_points' => 158, 'week_practice' => 60, 'week_practice_sessions' => 3,
        'month_points' => 158, 'month_practice' => 60, 'month_practice_sessions' => 3,
    ]);
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $long, 'confirmed_on' => '2027-01-20']);

    $two = wssRecord($learner->id, $long, AnswerVerdict::Passed, $now->addMinute(), wssCard($now, 10));

    expect($two->weekAdded)->toBe(2)
        ->and($two->week?->points)->toBe(160)
        ->and($two->week?->wordPoints())->toBe(100)
        ->and($two->week?->cap)->toBe(100)
        ->and($two->week?->dayMax())->toBe(160)
        ->and($two->week?->practicePoints)->toBe(60)
        ->and($two->week?->practiceSessions)->toBe(3)
        ->and($two->week?->practiceSessionsLimit)->toBe(3)
        ->and($two->week?->practicePerSession)->toBe(20);

    $day = wssDay($learner->id, '2027-02-10');
    expect($day?->week_points)->toBe(160)
        ->and($day?->week_practice)->toBe(60)
        ->and($day?->week_capped_at)->not->toBeNull();
});

it('applies the limits of Pro: 30 new words and a cap of 150', function (): void {
    $learner = Learner::factory()->create();
    $lexemes = wssLexemes(31);
    $now = wssAt('2027-02-10 09:00');

    foreach ($lexemes as $i => $lexeme) {
        $outcome = wssNew($learner->id, $lexeme, $now->addMinutes($i), plan: Plan::Pro);
    }

    expect($outcome->weekAdded)->toBe(0)
        ->and($outcome->week?->category)->toBe(ScoreCategory::Pro)
        ->and($outcome->week?->cap)->toBe(150)
        ->and($outcome->week?->newLimit)->toBe(30)
        ->and(wssDay($learner->id, '2027-02-10')?->week_points)->toBe(60);
});

it('counts one answer in a Free week and a Pro month by the limits of each', function (): void {
    $learner = Learner::factory()->create();
    $lexemes = wssLexemes(22);

    // Monday 29 March in Free fixes the week; Thursday 1 April in Pro fixes April.
    wssNew($learner->id, $lexemes[0], wssAt('2027-03-29 10:00'), plan: Plan::Free);
    $thursday = wssAt('2027-04-01 10:00');
    foreach (array_slice($lexemes, 1) as $i => $lexeme) {
        $outcome = wssNew($learner->id, $lexeme, $thursday->addMinutes($i), plan: Plan::Pro);
    }

    // The 21st new word of Thursday: 0 in the Free week, 2 in the Pro month.
    expect($outcome->week?->category)->toBe(ScoreCategory::Free)
        ->and($outcome->month?->category)->toBe(ScoreCategory::Pro)
        ->and($outcome->weekAdded)->toBe(0)
        ->and($outcome->monthAdded)->toBe(2)
        ->and($outcome->reason)->toBe(WordScoreReason::Credited)
        ->and($outcome->toApi()['today_month'] ?? null)->not->toBeNull();

    $day = wssDay($learner->id, '2027-04-01');
    expect($day?->week_points)->toBe(40)
        ->and($day?->month_points)->toBe(42)
        ->and($day?->week_new)->toBe(20)
        ->and($day?->month_new)->toBe(21);
});

it('keeps the category of the week after a plan change inside it', function (): void {
    $learner = Learner::factory()->create();
    [$a, $b] = wssLexemes(2);

    wssNew($learner->id, $a, wssAt('2027-02-10 10:00'), plan: Plan::Free);
    $pro = wssNew($learner->id, $b, wssAt('2027-02-11 10:00'), plan: Plan::Pro);

    expect($pro->week?->category)->toBe(ScoreCategory::Free)
        ->and($pro->week?->cap)->toBe(100)
        ->and($pro->month?->category)->toBe(ScoreCategory::Free)
        ->and($pro->firstCreditOfWeek)->toBeFalse();
});

it('takes the rating day of Tashkent at the moment of the answer, across midnight', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);

    // 23:59:30 Tashkent on the 10th: a wrong answer on a due card closes the 10th only.
    $late = wssAt('2027-02-10 23:59:30');
    expect(wssRecord($learner->id, $lexeme, AnswerVerdict::Failed, $late, wssCard($late, 3))->reason)->toBe(WordScoreReason::Closed);
    // 00:00:30 Tashkent on the 11th is still the 10th in UTC (19:00:30): a new rating day.
    $after = wssAt('2027-02-11 00:00:30');
    expect($after->toDateString())->toBe('2027-02-10');

    $outcome = wssNew($learner->id, $lexeme, $after);
    expect($outcome->kind)->toBe(ScoreKind::New)
        ->and(ScoreCredit::query()->sole()->rating_day->toDateString())->toBe('2027-02-11')
        ->and(wssDay($learner->id, '2027-02-11'))->not->toBeNull();
});

it('records without counting in shadow mode and in live before the start of the rules', function (string $mode, string $startsOn): void {
    config()->set('leagues.scoring.mode', $mode);
    config()->set('leagues.scoring.versions.2.starts_on', $startsOn);
    $learner = Learner::factory()->create();
    [$new, $old] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $old, 'confirmed_on' => '2027-01-20']);

    $outcome = wssNew($learner->id, $new, $now);
    $long = wssRecord($learner->id, $old, AnswerVerdict::Passed, $now, wssCard($now, 8));

    expect($outcome->reason)->toBe(WordScoreReason::Credited)
        ->and($outcome->kind)->toBe(ScoreKind::New)
        ->and($outcome->weekAdded)->toBe(0)
        ->and($outcome->visible)->toBeFalse()
        ->and($outcome->toApi())->toBeNull()
        ->and($long->kind)->toBe(ScoreKind::Long)
        ->and(wssNew($learner->id, $new, $now)->toApi())->toBeNull();

    $day = wssDay($learner->id, '2027-02-10');
    expect($day?->week_version)->toBe(1)
        ->and($day?->raw_points)->toBe(7)
        ->and($day?->new_count)->toBe(1)
        ->and($day?->long_count)->toBe(1)
        ->and($day?->week_points)->toBe(0)
        ->and($day?->month_points)->toBe(0)
        ->and(ScoreCredit::query()->count())->toBe(2)
        ->and(LearnerScorePeriod::query()->pluck('rules_version')->unique()->all())->toBe([1])
        ->and(wssLexeme($learner->id, $old)?->first_long_on)->toBeNull(); // nothing counted: no achievement progress
})->with([
    'shadow' => ['shadow', '2027-02-01'],
    'live before the start' => ['live', '2027-03-01'],
]);

it('takes the game out with the switch, and nothing else', function (): void {
    config()->set('leagues.scoring.game_enabled', false);
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);
    $now = wssAt('2027-02-10 12:00');

    expect(app(AnswerScoreRecorder::class)->recordsGame())->toBeFalse()
        ->and(app(AnswerScoreRecorder::class)->records())->toBeTrue()
        ->and(wssRecord($learner->id, $lexeme, AnswerVerdict::Failed, $now, source: ScoreSource::Game)->reason)->toBe(WordScoreReason::Off)
        ->and(LearnerLexeme::query()->count())->toBe(0)
        ->and(wssNew($learner->id, $lexeme, $now)->kind)->toBe(ScoreKind::New);
});

it('never pays a new word from the game: the first right answer there confirms the lexeme and pays the due repetition only', function (): void {
    $learner = Learner::factory()->create();
    [$fresh, $due] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');

    // A word graduated an hour ago (interval 1, not due) and one that is due: neither is "new".
    $early = wssRecord($learner->id, $fresh, AnswerVerdict::Passed, $now, wssCard($now, 1, 0.04), source: ScoreSource::Game, sourceId: 55);
    $paid = wssRecord($learner->id, $due, AnswerVerdict::Passed, $now, wssCard($now, 3), source: ScoreSource::Game, sourceId: 55);

    expect($early->reason)->toBe(WordScoreReason::Early)
        ->and(wssLexeme($learner->id, $fresh))->toBeNull() // not in play today: nothing written
        ->and($paid->kind)->toBe(ScoreKind::Review)
        ->and(wssLexeme($learner->id, $due)?->confirmed_source)->toBe('game')
        ->and(ScoreCredit::query()->where('kind', 'new')->count())->toBe(0)
        ->and(ScoreCredit::query()->sole()->source)->toBe(ScoreSource::Game)
        ->and(ScoreCredit::query()->sole()->source_id)->toBe(55);
});

it('reads the card for every answer (the learning check) and the plan only for the first credit of the day', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme, $other] = wssLexemes(2);
    $now = wssAt('2027-02-10 12:00');
    LearnerLexeme::factory()->create(['learner_id' => $learner->id, 'lexeme_id' => $lexeme, 'confirmed_on' => '2027-01-20']);
    $calls = ['before' => 0, 'plan' => 0];
    $before = function () use (&$calls, $now): CardStateBefore {
        $calls['before']++;

        return wssCard($now, 3);
    };
    $plan = function () use (&$calls): Plan {
        $calls['plan']++;

        return Plan::Free;
    };

    // A failed answer: the card is read once (is it still being learnt?), the plan never.
    wssRecord($learner->id, $lexeme, AnswerVerdict::Failed, $now, $before, $plan);
    expect($calls)->toBe(['before' => 1, 'plan' => 0]);

    wssRecord($learner->id, $other, AnswerVerdict::Passed, $now, $before, $plan); // the first credit of the day: the plan
    expect($calls)->toBe(['before' => 2, 'plan' => 1]);

    wssRecord($learner->id, $other, AnswerVerdict::Passed, $now, $before, $plan); // spent: the card for the check, nothing else
    expect($calls)->toBe(['before' => 3, 'plan' => 1]);
});

it('gives the score block of the API only for a visible answer', function (): void {
    $learner = Learner::factory()->create();
    [$lexeme] = wssLexemes(1);

    $outcome = wssNew($learner->id, $lexeme, wssAt('2027-02-10 12:00'));

    expect($outcome->toApi())->toBe([
        'kind' => 'new',
        'reason' => 'credited',
        'base' => 2,
        'week' => 2,
        'month' => 2,
        'today' => ['points' => 2, 'cap' => 160, 'category' => 'free', 'words' => ['points' => 2, 'cap' => 100], 'new' => [1, 20], 'review' => [0, 20], 'practice' => ['points' => 0, 'max' => 60, 'sessions' => [0, 3]]],
        'today_month' => null,
    ])->and(wssNew($learner->id, $lexeme, wssAt('2027-02-10 12:05'))->toApi())->toBe([
        'kind' => null,
        'reason' => 'already_today',
        'base' => 0,
        'week' => 0,
        'month' => 0,
        'today' => null,
        'today_month' => null,
    ]);
});
