<?php

declare(strict_types=1);

use App\Domain\Twa\Services\JwtService;
use App\Models\Learner;
use App\Models\Lexeme;
use App\Models\ScoreCredit;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CardAnswers;
use Tests\Support\HotPathFixtures as Fx;

/*
 * docs/44 §2.1, T4: the review of a lesson (`lesson_review`) pays the NEW word - 2 points - for a right pick on the FIRST serve of the word
 * in the round, once per lexeme; a wrong first serve pays nothing and no later serve does; a replayed round and a confirmed lexeme pay 0.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // A test plays more than a minute's worth of requests: the common limiter is not what it is about.
    RateLimiter::for('twa-api', fn () => Limit::none());
    RateLimiter::for('twa-review', fn () => Limit::none());
    // Wednesday 2026-11-25 10:00 in Tashkent.
    $this->travelTo(CarbonImmutable::parse('2026-11-25 05:00:00', 'UTC'));
    config([
        'leagues.timezone' => 'Asia/Tashkent',
        'leagues.scoring.mode' => 'live',
        'leagues.scoring.versions.2.starts_on' => '2026-11-01',
        'learning.lesson_review' => ['enabled' => true, 'max_words' => 20, 'max_serves_per_word' => 3],
        'billing.plans.free.limits.new_words_per_day' => 30,
        'practice.access' => 'all', 'practice.plan' => 'all', 'game.access' => 'off',
    ]);
});

/** @return array{learner: Learner, headers: array<string, string>, lessons: array<string, mixed>, words: array<string, array{active: list<int>, inactive: list<int>}>} */
function lrsWorld(int $perLesson = 4): array
{
    ['course' => $course, 'lessons' => $lessons, 'words' => $words] = Fx::course([1 => [1 => $perLesson, 2 => $perLesson]]);
    foreach ([...$words['1.1']['active'], ...$words['1.2']['active']] as $wordId) {
        DB::table('words')->where('id', $wordId)->update(['lexeme_id' => Lexeme::factory()->create()->id]);
    }
    $learner = Learner::factory()->onboarded()->create(['timezone' => 'Asia/Tashkent', 'active_course_id' => $course->id, 'daily_goal' => 10, 'interface_locale' => 'ru']);

    return ['learner' => $learner, 'headers' => ['Authorization' => 'Bearer '.app(JwtService::class)->issue($learner->id)['token']], 'lessons' => $lessons, 'words' => $words];
}

/** Studies the lesson to its end (right answers): the words are "met today". */
function lrsStudy(object $test, array $headers, int $lessonId): void
{
    $opened = $test->withHeaders($headers)->postJson('/api/twa/training/sessions', ['mode' => 'lesson', 'lesson_id' => $lessonId])->assertOk()->json();
    $card = $opened['card'];
    for ($guard = 0; $card !== null && $guard < 200; $guard++) {
        $card = $test->withHeaders($headers)->postJson("/api/twa/training/sessions/{$opened['session_id']}/review", CardAnswers::body($card))->assertOk()->json('card');
    }
    $test->withHeaders($headers)->postJson("/api/twa/training/sessions/{$opened['session_id']}/finish")->assertOk();
}

/**
 * Plays the review of the lesson; `$wrongFirst` word ids are answered wrong on their first serve, the rest right.
 *
 * @param  list<int>  $wrongFirst
 * @return list<array{word_id: int, serve: int, score: mixed}> the answers in order
 */
function lrsPlay(object $test, array $headers, int $lessonId, array $wrongFirst = []): array
{
    $start = $test->withHeaders($headers)->postJson('/api/twa/training/sessions', ['mode' => 'lesson_review', 'lesson_id' => $lessonId])->assertOk()->json();
    $seen = [];
    $out = [];
    $card = $start['card'];
    for ($guard = 0; $card !== null && $guard < 200; $guard++) {
        $id = (int) $card['word_id'];
        $seen[$id] = ($seen[$id] ?? 0) + 1;
        $right = ! (in_array($id, $wrongFirst, true) && $seen[$id] === 1);
        $response = $test->withHeaders($headers)->postJson("/api/twa/training/sessions/{$start['session_id']}/review", CardAnswers::body($card, $right ? 4 : 2))->assertOk();
        $out[] = ['word_id' => $id, 'serve' => $seen[$id], 'score' => $response->json('score')];
        $card = $response->json('card');
    }

    return $out;
}

it('pays the new word - 2 points - for a right first serve, with the score block in the answer', function (): void {
    ['learner' => $learner, 'headers' => $h, 'lessons' => $lessons] = lrsWorld();
    lrsStudy($this, $h, $lessons['1.1']->id);

    $answers = lrsPlay($this, $h, $lessons['1.1']->id);

    expect($answers)->toHaveCount(4);
    foreach ($answers as $answer) {
        expect($answer['score'])->toMatchArray(['kind' => 'new', 'reason' => 'credited', 'base' => 2, 'week' => 2, 'month' => 2]);
    }
    expect(ScoreCredit::query()->where('learner_id', $learner->id)->where('source', 'lesson_review')->where('kind', 'new')->count())->toBe(4)
        ->and((int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points'))->toBe(8);
});

it('pays nothing for a word wrong on its first serve, and nothing for a right second serve of it', function (): void {
    ['learner' => $learner, 'headers' => $h, 'lessons' => $lessons, 'words' => $words] = lrsWorld();
    lrsStudy($this, $h, $lessons['1.1']->id);
    $wrong = $words['1.1']['active'][0];

    $answers = lrsPlay($this, $h, $lessons['1.1']->id, [$wrong]);

    $byServe = [];
    foreach ($answers as $a) {
        $byServe[$a['word_id']][$a['serve']] = $a['score'];
    }
    expect($byServe[$wrong][1]['kind'] ?? null)->toBeNull()
        ->and($byServe[$wrong][1]['base'])->toBe(0)
        ->and($byServe[$wrong][2])->toBeNull();      // the second serve is not scored at all
    foreach (array_diff($words['1.1']['active'], [$wrong]) as $id) {
        expect($byServe[$id][1]['base'])->toBe(2);
    }
    expect((int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points'))->toBe(6);
});

it('pays nothing when the round is played again', function (): void {
    ['learner' => $learner, 'headers' => $h, 'lessons' => $lessons] = lrsWorld();
    lrsStudy($this, $h, $lessons['1.1']->id);
    lrsPlay($this, $h, $lessons['1.1']->id);
    $points = (int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points');

    $again = lrsPlay($this, $h, $lessons['1.1']->id);

    expect($points)->toBe(8)
        ->and(array_unique(array_map(fn (array $a): int => $a['score']['base'] ?? 0, $again)))->toBe([0])
        ->and((int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points'))->toBe(8);
});

it('pays nothing for a lexeme that was confirmed already (a copy of the word in another lesson)', function (): void {
    ['learner' => $learner, 'headers' => $h, 'lessons' => $lessons, 'words' => $words] = lrsWorld();
    $shared = DB::table('words')->where('id', $words['1.1']['active'][0])->value('lexeme_id');
    DB::table('words')->where('id', $words['1.2']['active'][0])->update(['lexeme_id' => $shared]);
    lrsStudy($this, $h, $lessons['1.1']->id);
    lrsStudy($this, $h, $lessons['1.2']->id);
    lrsPlay($this, $h, $lessons['1.1']->id);

    $second = lrsPlay($this, $h, $lessons['1.2']->id);

    $copy = array_values(array_filter($second, fn (array $a): bool => $a['word_id'] === $words['1.2']['active'][0]))[0];
    expect($copy['score']['base'])->toBe(0)
        ->and(array_sum(array_map(fn (array $a): int => $a['score']['base'] ?? 0, $second)))->toBe(6)
        ->and((int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points'))->toBe(14);
});

it('keeps to the limit of new words a day of the plan: the words over it are paid 0', function (): void {
    config(['billing.plans.free.limits.new_words_per_day' => 40]);
    ['learner' => $learner, 'headers' => $h, 'lessons' => $lessons] = lrsWorld(18);
    lrsStudy($this, $h, $lessons['1.1']->id);
    lrsStudy($this, $h, $lessons['1.2']->id);

    lrsPlay($this, $h, $lessons['1.1']->id);
    $second = lrsPlay($this, $h, $lessons['1.2']->id);

    // The limit is the one the answer itself reports (`today.new = [spent, limit]`): Free 20, Pro 30.
    $limit = collect($second)->pluck('score.today.new.1')->filter()->last();
    $paid = ScoreCredit::query()->where('learner_id', $learner->id)->where('kind', 'new')->where('week_points', '>', 0)->count();
    expect($limit)->toBeIn([20, 30])->and($paid)->toBe($limit)
        ->and((int) DB::table('score_credits')->where('learner_id', $learner->id)->sum('week_points'))->toBe(2 * $limit)
        ->and(collect($second)->last()['score']['week'])->toBe(0);
});

it('touches no table of the points and answers score: null with the word points off', function (): void {
    ['headers' => $h, 'lessons' => $lessons] = lrsWorld();
    lrsStudy($this, $h, $lessons['1.1']->id);
    config(['leagues.scoring.mode' => 'off']);

    DB::enableQueryLog();
    $answers = lrsPlay($this, $h, $lessons['1.1']->id);
    $sql = implode("\n", array_column(DB::getQueryLog(), 'query'));

    expect(array_column($answers, 'score'))->each->toBeNull()
        ->and($sql)->not->toContain('learner_lexemes')->not->toContain('learner_score_days')->not->toContain('score_credits');
});
