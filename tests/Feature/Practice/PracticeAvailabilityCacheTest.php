<?php

declare(strict_types=1);

use App\Domain\Content\Services\CourseCatalogService;
use App\Domain\Learning\Services\CardPicker;
use App\Domain\Learning\Support\NewCardBudget;
use App\Domain\Learning\Support\TrainingScope;
use App\Domain\Operations\Support\PureCache;
use App\Domain\Practice\DTO\ModeAvailability;
use App\Domain\Practice\Services\PracticeAvailabilityCache;
use App\Models\Course;
use App\Models\Learner;
use App\Models\Lesson;
use App\Models\PracticeItem;
use App\Models\Word;
use App\Models\WordRepetition;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Testing\TestResponse;
use Tests\Support\Practice\PracticeKit;
use Tests\Support\QueryLog;

/*
 * docs/19 §2.2 (`practice:avail:v1:*`): the report of the availability of the material that the practice hub shows is cached per
 * (learner, course, lesson, locale) under the version of the learner and the version of the course. The hub SHOWS it; starting a
 * session counts from the database (PracticeSessionTest and the others of this directory run on that).
 */

uses(RefreshDatabase::class);

/**
 * The statements of the hub (the learner of TwaAuth included): with the report counted - the words and the tasks with their
 * versions on top of the rest (the translations of the words are cached by their own resolver here, so they are not in this count; a
 * cold system adds one) - and from the cache: the learner, the course, the lesson, the records, the session, the battles.
 */
const AVAIL_CACHE_HUB_COUNTED = 9;
const AVAIL_CACHE_HUB_CACHED = 6;

beforeEach(function (): void {
    PracticeKit::openAccess();
});

/** @return array{0: Learner, 1: Course, 2: Lesson, 3: list<Word>} the learner has met `$introduced` of the `$words` words */
function availWorld(int $words = 6, int $introduced = 6, string $locale = 'ru'): array
{
    [$course, $lesson] = PracticeKit::course("english-{$locale}");
    $learner = Learner::factory()->create(['interface_locale' => $locale, 'active_course_id' => $course->id]);
    $list = PracticeKit::words($lesson, $words);
    foreach ($list as $i => $word) {
        $word->update(['translation' => 'перевод '.($i + 1)]);
        if ($i < $introduced) {
            PracticeKit::introduce($learner, $word, 'review');
        }
    }

    return [$learner, $course, $lesson, $list];
}

function availHub(Learner $learner, Course $course, ?Lesson $lesson = null): TestResponse
{
    $query = $lesson === null ? '' : "&lesson_id={$lesson->id}";

    return test()->withHeaders(PracticeKit::headers($learner))->getJson("/api/twa/practice/hub?course={$course->slug}{$query}");
}

function availKey(Learner $learner, Course $course, ?Lesson $lesson = null, string $locale = 'ru'): string
{
    return app(PracticeAvailabilityCache::class)->key($learner->id, $course->id, $lesson?->id, $locale);
}

function availPairs(TestResponse $response): array
{
    return collect($response->assertOk()->json('modes'))->firstWhere('mode', 'pairs');
}

/** One new-card step of the daily review of the course, through the real picker; the card is pushed out of "due" so the next step introduces again. */
function availIntroduce(Learner $learner, Course $course): void
{
    $pick = app(CardPicker::class)->pickNext($learner->id, TrainingScope::daily($course->id), NewCardBudget::unlimited());
    if ($pick->repetition !== null) {
        WordRepetition::query()->whereKey($pick->repetition->id)->update(['next_review_at' => now()->addDays(3)]);
    }
}

it('does not count the availability again on the second showing of the hub, and the answers are the same', function (): void {
    [$learner, $course, $lesson, $words] = availWorld();
    foreach ($words as $i => $word) {
        PracticeItem::factory()->collocation()->published()->forLesson($lesson)->targeting($word)->create();
        PracticeItem::factory()->sentence()->published()->forLesson($lesson)->targeting([$word, $words[($i + 1) % 6]])->create();
    }
    availHub($learner, $course, $lesson)->assertOk(); // warms what every first request warms (the entitlement)
    PureCache::store()->forget(availKey($learner, $course, $lesson));

    $first = null;
    $second = null;
    $cold = QueryLog::during(function () use (&$first, $learner, $course, $lesson): void {
        $first = availHub($learner, $course, $lesson)->assertOk()->json();
    });
    $warm = QueryLog::during(function () use (&$second, $learner, $course, $lesson): void {
        $second = availHub($learner, $course, $lesson)->assertOk()->json();
    });

    expect(count($cold))->toBe(AVAIL_CACHE_HUB_COUNTED, implode("\n", $cold))
        ->and(count($warm))->toBe(AVAIL_CACHE_HUB_CACHED, implode("\n", $warm))
        ->and(QueryLog::matching($warm, '/from ["`](words|word_translations|practice_items|practice_item_versions)["`]/'))->toBe([])
        ->and($second)->toBe($first)
        ->and($first['modes'][0])->toMatchArray(['mode' => 'pairs', 'state' => 'available', 'available' => 6]);
});

it('answers the same JSON with the cache and without it', function (): void {
    [$learner, $course, $lesson] = availWorld();

    $cold = availHub($learner, $course, $lesson)->assertOk()->json();
    $cached = availHub($learner, $course, $lesson)->assertOk()->json();
    Cache::flush();
    $afterFlush = availHub($learner, $course, $lesson)->assertOk()->json();

    $wholeCold = availHub($learner, $course)->assertOk()->json();
    $wholeCached = availHub($learner, $course)->assertOk()->json();

    expect($cached)->toBe($cold)
        ->and($afterFlush)->toBe($cold)
        ->and($wholeCached)->toBe($wholeCold);
});

it('shows new words at once after the real path introduces them (CardPicker), and not before', function (): void {
    [$learner, $course, $lesson] = availWorld(words: 5, introduced: 0);

    expect(availPairs(availHub($learner, $course, $lesson)))->toMatchArray(['state' => 'not_enough', 'available' => 0, 'reason' => 'no_words']);
    $before = availKey($learner, $course, $lesson);

    foreach (range(1, 4) as $_) {
        availIntroduce($learner, $course);
    }

    expect(WordRepetition::query()->where('learner_id', $learner->id)->count())->toBe(4)
        ->and(availKey($learner, $course, $lesson))->not->toBe($before)
        ->and(availPairs(availHub($learner, $course, $lesson)))->toMatchArray(['state' => 'available', 'available' => 4, 'reason' => null]);
});

it('raises the version of the learner once per row, not on a card that was already served and not when the pick rolls back', function (): void {
    [$learner, $course] = availWorld(words: 3, introduced: 0);
    $versionKey = PracticeAvailabilityCache::versionKey($learner->id);

    availIntroduce($learner, $course);
    expect((int) Cache::get($versionKey, 0))->toBe(1);

    // The card is served again (a due card): no row came, nothing to move.
    WordRepetition::query()->update(['next_review_at' => now()->subMinute()]);
    app(CardPicker::class)->pickNext($learner->id, TrainingScope::daily($course->id), NewCardBudget::unlimited());
    expect((int) Cache::get($versionKey, 0))->toBe(1);

    // A transaction of the caller that rolls back: the row is gone, and so is the bump.
    try {
        DB::transaction(function () use ($learner, $course): void {
            availIntroduce($learner, $course);
            throw new RuntimeException('the caller failed');
        });
    } catch (RuntimeException) {
    }
    expect((int) Cache::get($versionKey, 0))->toBe(1)
        ->and(WordRepetition::query()->where('learner_id', $learner->id)->count())->toBe(1);
});

it('reads the version of the learner and of the course as a string, the way Redis hands a number back', function (): void {
    [$learner, $course, $lesson] = availWorld();
    Cache::put(PracticeAvailabilityCache::versionKey($learner->id), '2', 600);
    Cache::put(CourseCatalogService::courseTreeVersionKey($course->id), '7', 600);

    expect(availKey($learner, $course, $lesson))->toBe("practice:avail:v1:{$learner->id}:{$course->id}:{$lesson->id}:ru:n2:c7");

    availHub($learner, $course, $lesson)->assertOk();
    $second = QueryLog::during(fn () => availHub($learner, $course, $lesson)->assertOk());

    expect(PureCache::store()->has(availKey($learner, $course, $lesson)))->toBeTrue()
        ->and(QueryLog::matching($second, '/from ["`]words["`]/'))->toBe([]);

    // The key of a whole course names the lesson 0.
    expect(availKey($learner, $course))->toBe("practice:avail:v1:{$learner->id}:{$course->id}:0:ru:n2:c7");
});

it('counts again when the version of the course moves: a word added to the lesson is shown', function (): void {
    [$learner, $course, $lesson] = availWorld(words: 3, introduced: 3);

    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);

    $extra = PracticeKit::words($lesson, 1, $learner, ['translation' => 'перевод 9'], 'review');
    expect($extra)->toHaveCount(1);
    // Not yet: the course did not change its version, the learner's key is the same (the row was not written by the picker).
    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);

    Cache::increment(CourseCatalogService::courseTreeVersionKey($course->id));

    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(4);
});

it('forgets the report after its TTL', function (): void {
    [$learner, $course, $lesson] = availWorld(words: 3, introduced: 3);
    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);

    PracticeKit::words($lesson, 1, $learner, ['translation' => 'перевод 9'], 'review');
    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);

    $this->travel(PracticeAvailabilityCache::TTL + 1)->seconds();

    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(4);
});

it('answers 200 with the report counted from the database when the cache throws, and reports it', function (): void {
    Exceptions::fake();
    [$learner, $course, $lesson] = availWorld();
    $expected = availHub($learner, $course, $lesson)->assertOk()->json();
    Cache::flush();

    app()->instance(PureCache::CONTAINER_KEY, new class(new ArrayStore) extends Repository
    {
        public function get($key, $default = null): mixed
        {
            throw new RuntimeException('redis-cache is down');
        }

        public function put($key, $value, $ttl = null): bool
        {
            throw new RuntimeException('redis-cache is down');
        }
    });

    $queries = QueryLog::during(function () use ($learner, $course, $lesson, $expected): void {
        expect(availHub($learner, $course, $lesson)->assertOk()->json())->toBe($expected);
    });

    expect(QueryLog::matching($queries, '/from ["`]words["`]/'))->not->toBe([]);
    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'redis-cache is down');
});

it('does not throw when the version of the learner cannot be raised', function (): void {
    Exceptions::fake();
    Cache::shouldReceive('increment')->once()->andThrow(new RuntimeException('redis is down'));

    app(PracticeAvailabilityCache::class)->bump(1);

    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'redis is down');
});

it('counts again when what is stored is not a report of the expected shape', function (): void {
    [$learner, $course, $lesson] = availWorld();
    $expected = availHub($learner, $course, $lesson)->assertOk()->json();

    foreach ([['pairs' => ['available' => 'x']], ['pairs' => 'no'], 'text', [], ['pairs' => ['is_available' => true, 'available' => 1, 'required' => 3, 'reason' => 5]]] as $garbage) {
        PureCache::store()->put(availKey($learner, $course, $lesson), $garbage, 600);

        expect(availHub($learner, $course, $lesson)->assertOk()->json())->toBe($expected);
    }
});

it('keeps the reports of another learner, course, lesson and language apart', function (): void {
    [$learner, $course, $lesson] = availWorld();
    $other = Learner::factory()->create(['interface_locale' => 'ru']);

    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(6);
    // The other learner has met no word of the lesson: the report of the first one is not theirs.
    expect(availPairs(availHub($other, $course, $lesson)))->toMatchArray(['state' => 'not_enough', 'available' => 0]);

    [$secondCourse, $secondLesson] = PracticeKit::course('english-other');
    foreach (PracticeKit::words($secondLesson, 3, $learner, state: 'review') as $i => $word) {
        $word->update(['translation' => 'другой '.($i + 1)]);
    }
    expect(availPairs(availHub($learner, $secondCourse, $secondLesson)))->toMatchArray(['available' => 3]);

    // The whole course and one lesson of it are two keys; so are two languages and two learners.
    $keys = [
        availKey($learner, $course, $lesson),
        availKey($learner, $course),
        availKey($learner, $course, $lesson, 'uz'),
        availKey($other, $course, $lesson),
        availKey($learner, $secondCourse, $secondLesson),
    ];
    expect(array_unique($keys))->toHaveCount(5);
});

it('stores the report as arrays of scalars and gives the same objects back', function (): void {
    [$learner, $course, $lesson] = availWorld();
    availHub($learner, $course, $lesson)->assertOk();

    $stored = PureCache::store()->get(availKey($learner, $course, $lesson));

    expect($stored)->toBeArray()->and($stored['pairs'])->toBe(['is_available' => true, 'available' => 6, 'required' => 3, 'reason' => null]);

    $report = app(PracticeAvailabilityCache::class)->remember($learner, $course, $lesson, 'ru', fn (): array => throw new LogicException('must come from the cache'));
    expect($report['pairs'])->toEqual(ModeAvailability::enough(6, 3))
        ->and(ModeAvailability::fromArray(ModeAvailability::unavailable(3)->toStoredArray()))->toEqual(ModeAvailability::unavailable(3))
        ->and(ModeAvailability::fromArray(['available' => 1]))->toBeNull();
});

it('does not use the cache to start a session: the opening counts from the database', function (): void {
    [$learner, $course, $lesson] = availWorld(words: 3, introduced: 3);
    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);

    // The hub still says "available" from the cache; the words are gone from the database - the opening refuses with the exact numbers.
    WordRepetition::query()->where('learner_id', $learner->id)->delete();

    expect(availPairs(availHub($learner, $course, $lesson))['available'])->toBe(3);
    test()->withHeaders(PracticeKit::headers($learner))
        ->postJson('/api/twa/practice/sessions', ['mode' => 'pairs', 'course' => $course->slug, 'lesson_id' => $lesson->id])
        ->assertStatus(422)
        ->assertJsonPath('error.details.available', 0);
});
