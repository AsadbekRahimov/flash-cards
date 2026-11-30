<?php

declare(strict_types=1);

namespace App\Domain\Game\Services\Runs;

use App\Domain\Content\Services\CourseCatalogService;
use App\Domain\Content\Services\DeckTitles;
use App\Domain\Content\Services\PlatformDistractorPool;
use App\Domain\Content\Services\WordAudioService;
use App\Domain\Content\Services\WordTranslationResolver;
use App\Domain\Content\Support\Phrase;
use App\Domain\Game\DTO\AuthoredCandidate;
use App\Domain\Game\DTO\PublicDistractors;
use App\Domain\Game\DTO\RunComposition;
use App\Domain\Game\DTO\RunLimits;
use App\Domain\Game\DTO\RunPool;
use App\Domain\Game\DTO\RunPoolWord;
use App\Domain\Game\DTO\RunSnapshot;
use App\Domain\Game\Enums\RunKind;
use App\Domain\Game\Exceptions\GameException;
use App\Domain\Game\Services\Tasks\PracticeTaskAdapter;
use App\Domain\Game\Support\CityNames;
use App\Domain\Game\Support\RunComposer;
use App\Domain\Learning\Services\GapFillBuilder;
use App\Domain\Practice\DTO\LocaleSet;
use App\Domain\Practice\DTO\MaterialScope;
use App\Domain\Practice\DTO\MaterialWord;
use App\Domain\Practice\Enums\PracticeItemType;
use App\Domain\Practice\Services\Modes\PairsMode;
use App\Domain\Practice\Services\PracticeMaterialService;
use App\Domain\Practice\Support\SeededShuffle;
use App\Models\Course;
use App\Models\Learner;
use App\Models\Lesson;
use App\Models\PracticeItemVersion;
use App\Models\Stage;
use App\Models\Word;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use LogicException;

/**
 * The snapshot of a run of a stop (docs/18 §12.3.1): the pools - read BEFORE the transaction, without a lock - and the composition.
 *
 * 1. The words: `PracticeMaterialService::introducedWords` of the lesson; none - the stop is locked (409 `stop_locked`: the lesson was
 *    not started in the cards); fewer than `min_elements` - the pool widens to the city (`MaterialScope::forStage`, `scope_widened`);
 *    still fewer - 422 `game_not_enough_material {reason: no_words}`.
 * 2. The authored tasks: `eligibleItems` of the three types for the lesson, then for the city; no more than `authored_max`, no more
 *    than one dictation, chosen by the seed; built by the handlers of the practice (`PracticeTaskAdapter`), which drop a dictation
 *    whose clip is missing.
 * 3. The distractors: one query - up to `distractor_pool` active words of the course outside the pool, with their translations;
 *    and as many of the public courses of the platform (`Course::scopePublicPlatform`, the cached {@see PlatformDistractorPool}),
 *    read only if the composer runs short of the words of the run and of the course ({@see PublicDistractors}).
 *
 * The seed is `random_bytes(32)`, used here and NOT stored (the layout is in the snapshot); a test passes its own and gets the same
 * composition every time.
 */
#[Scoped]
final class RunSnapshotBuilder
{
    public function __construct(
        private readonly PracticeMaterialService $material,
        private readonly PracticeTaskAdapter $authored,
        private readonly WordAudioService $wordAudio,
        private readonly WordTranslationResolver $translations,
        private readonly GapFillBuilder $gaps,
        private readonly CourseCatalogService $catalog,
        private readonly DeckTitles $titles,
        private readonly PlatformDistractorPool $platform,
    ) {}

    /**
     * @throws GameException stop_locked | game_not_enough_material
     */
    public function forStop(Learner $learner, Course $course, Lesson $lesson, LocaleSet $locales, ?string $seed = null): RunSnapshot
    {
        $seed ??= SeededShuffle::newSeed();
        $limits = RunLimits::for(RunKind::Stop);
        $stage = $lesson->stage ?? throw new LogicException("The lesson {$lesson->id} has no stage.");

        $pool = $this->poolForStop($learner, $course, $lesson, $stage, $locales, $seed, $limits);
        $composition = RunComposer::compose($pool, $seed, $limits);
        if ($composition->count() < $limits->minElements) {
            throw GameException::notEnoughMaterial($composition->count(), $limits->minElements, 'no_words');
        }

        $courseTitle = [];
        $stageTitle = [];
        foreach ($locales->locales as $locale) {
            $courseTitle[$locale] = $this->catalog->title($course, $locale);
            $name = $this->titles->stageIn($course, $locale, $stage->title, $stage->title_uz);
            if ($name !== null) {
                $stageTitle[$locale] = $name;
            }
        }

        $snapshot = new RunSnapshot(
            kind: RunKind::Stop,
            locales: $locales->locales,
            elements: $composition->elements,
            events: $composition->events,
            courseSlug: $course->slug,
            courseTitle: $courseTitle,
            stageNumber: $stage->number,
            stageTitle: $stageTitle,
            city: CityNames::key($stage->number),
            lessonNumber: $lesson->number,
            lessonTitles: $this->titles->lessonTitles($course, $lesson, $locales->locales),
            scopeWidened: $pool->scopeWidened,
            flasksMax: $limits->flasks,
        );
        $snapshot->assertFits();

        return $snapshot;
    }

    /**
     * The snapshot of the daily caravan (docs/18 §12.3.1): tasks made of the words `$wordIds` (the order is the order of the pool:
     * the hard and the oldest due first), no authored tasks, no pairs, no city. The distractors are the course's and the public ones.
     *
     * @param  list<int>  $wordIds  active words of the learner, already chosen by `DailyCaravanService`
     *
     * @throws GameException game_not_enough_material
     */
    public function forDaily(Course $course, array $wordIds, LocaleSet $locales, ?string $seed = null): RunSnapshot
    {
        $seed ??= SeededShuffle::newSeed();
        $limits = RunLimits::for(RunKind::Daily);

        $words = $this->wordsByIds($wordIds, $locales);
        $poolWords = array_map(fn (MaterialWord $word): RunPoolWord => $this->poolWord($word, $locales, RunPoolWord::TIER_POOL), $words);
        $pool = new RunPool($locales, $poolWords, [], $this->distractors($course, $words, $locales), public: $this->publicDistractors($course, $locales));

        $composition = RunComposer::compose($pool, $seed, $limits);
        if ($composition->count() < $limits->minElements) {
            throw GameException::notEnoughMaterial($composition->count(), $limits->minElements, 'no_words');
        }

        $courseTitle = [];
        foreach ($locales->locales as $locale) {
            $courseTitle[$locale] = $this->catalog->title($course, $locale);
        }

        $snapshot = new RunSnapshot(
            kind: RunKind::Daily,
            locales: $locales->locales,
            elements: $composition->elements,
            events: $composition->events,
            courseSlug: $course->slug,
            courseTitle: $courseTitle,
            flasksMax: $limits->flasks,
        );
        $snapshot->assertFits();

        return $snapshot;
    }

    /**
     * The snapshot of the boss of a class (docs/18 §12.11, G2.9a): the same fight as {@see forBoss()} - the kinds in a circle, no pairs,
     * no authored tasks, no events, no flasks - on the words fixed in `class_caravans.boss_snapshot_words` at the start of the caravan.
     * There is no city: the boss of a class stands for the whole course of the group.
     *
     * @param  list<int>  $wordIds  the snapshot of the caravan (`BossWordPicker::pickForGroup`)
     *
     * @throws GameException game_not_enough_material
     */
    public function forClassBoss(Course $course, array $wordIds, LocaleSet $locales, ?string $seed = null): RunSnapshot
    {
        $seed ??= SeededShuffle::newSeed();
        $limits = RunLimits::for(RunKind::ClassBoss);

        $words = $this->wordsByIds($wordIds, $locales);
        $poolWords = array_map(fn (MaterialWord $word): RunPoolWord => $this->poolWord($word, $locales, RunPoolWord::TIER_POOL), $words);
        $pool = new RunPool($locales, $poolWords, [], $this->distractors($course, $words, $locales), public: $this->publicDistractors($course, $locales));

        $composition = RunComposer::compose($pool, $seed, $limits);
        if ($composition->count() < $limits->minElements) {
            throw GameException::notEnoughMaterial($composition->count(), $limits->minElements, 'no_words');
        }

        $courseTitle = [];
        foreach ($locales->locales as $locale) {
            $courseTitle[$locale] = $this->catalog->title($course, $locale);
        }

        $snapshot = new RunSnapshot(
            kind: RunKind::ClassBoss,
            locales: $locales->locales,
            elements: $composition->elements,
            events: [],
            courseSlug: $course->slug,
            courseTitle: $courseTitle,
            flasksMax: $limits->flasks,
        );
        $snapshot->assertFits();

        return $snapshot;
    }

    /**
     * The tasks of a day of a group cup (docs/33 §5.1, K5): built ONCE per day and shared by every participant - the same words, kinds,
     * options and right answers; only the order of the tasks and of the options differs per participant (the cup's projection). Like
     * {@see forClassBoss()}: the kinds in a circle, no pairs, no authored tasks, no events, no flasks - and exactly `$tasks` elements
     * ({@see RunLimits::forCup()}). `$wordIds` are the planned words of the day, spares included: a word the composer cannot turn into a
     * task (no three distractors that do not clash) is replaced by the next one of the seeded order. A `listen` needs the recording of
     * the word's current text; without one the circle takes another kind - decided here, so it is the same for everybody.
     *
     * `$locales` are ALL the supported locales: every participant reads the texts of the same snapshot in his own. The opaque ids are
     * random, so a second build of the same day is a different snapshot - the caller builds a day once, under the lock of its row.
     *
     * @param  list<int>  $wordIds
     *
     * @throws GameException game_not_enough_material
     */
    public function forCupDay(Course $course, array $wordIds, LocaleSet $locales, string $seed, int $tasks): RunComposition
    {
        $limits = RunLimits::forCup($tasks);

        $words = $this->wordsByIds($wordIds, $locales);
        $poolWords = array_map(fn (MaterialWord $word): RunPoolWord => $this->poolWord($word, $locales, RunPoolWord::TIER_POOL), $words);
        $pool = new RunPool($locales, $poolWords, [], $this->distractors($course, $words, $locales), public: $this->publicDistractors($course, $locales));

        $composition = RunComposer::compose($pool, $seed, $limits);
        if ($composition->count() < $limits->minElements) {
            throw GameException::notEnoughMaterial($composition->count(), $limits->minElements, 'no_words');
        }

        return $composition;
    }

    /**
     * The snapshot of the boss of a city (docs/18 §12.3.1, §12.3.4): tasks made of the hardest words `$wordIds` of the city (the kinds in
     * a circle), no authored tasks, no pairs, no events, no flasks. The set of words is fixed here - nothing the learner does in the
     * cards later changes this fight. The distractors are the course's and the public ones.
     *
     * @param  list<int>  $wordIds  active words of the learner in the city, already chosen by `BossWordPicker`
     *
     * @throws GameException game_not_enough_material
     */
    public function forBoss(Course $course, Stage $stage, array $wordIds, LocaleSet $locales, ?string $seed = null): RunSnapshot
    {
        $seed ??= SeededShuffle::newSeed();
        $limits = RunLimits::for(RunKind::Boss);

        $words = $this->wordsByIds($wordIds, $locales);
        $poolWords = array_map(fn (MaterialWord $word): RunPoolWord => $this->poolWord($word, $locales, RunPoolWord::TIER_POOL), $words);
        $pool = new RunPool($locales, $poolWords, [], $this->distractors($course, $words, $locales), public: $this->publicDistractors($course, $locales));

        $composition = RunComposer::compose($pool, $seed, $limits);
        if ($composition->count() < $limits->minElements) {
            throw GameException::notEnoughMaterial($composition->count(), $limits->minElements, 'no_words');
        }

        $courseTitle = [];
        $stageTitle = [];
        foreach ($locales->locales as $locale) {
            $courseTitle[$locale] = $this->catalog->title($course, $locale);
            $name = $this->titles->stageIn($course, $locale, $stage->title, $stage->title_uz);
            if ($name !== null) {
                $stageTitle[$locale] = $name;
            }
        }

        $snapshot = new RunSnapshot(
            kind: RunKind::Boss,
            locales: $locales->locales,
            elements: $composition->elements,
            events: [],
            courseSlug: $course->slug,
            courseTitle: $courseTitle,
            stageNumber: $stage->number,
            stageTitle: $stageTitle,
            city: CityNames::key($stage->number),
            flasksMax: $limits->flasks,
        );
        $snapshot->assertFits();

        return $snapshot;
    }

    /**
     * The active words by id in one query, in the order of `$ids`, with their translations.
     *
     * @param  list<int>  $ids
     * @return list<MaterialWord>
     */
    private function wordsByIds(array $ids, LocaleSet $locales): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var array<int, Word> $rows */
        $rows = Word::query()
            ->select('words.id', 'words.lesson_id', 'words.word', 'words.translation', 'words.audio_path', 'words.example', 'words.lexeme_id', 'words.part_of_speech', 'words.meta')
            ->whereIn('words.id', $ids)
            ->where('words.is_active', true)
            ->get()
            ->keyBy('id')
            ->all();

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($rows[$id])) {
                $ordered[] = $rows[$id];
            }
        }

        $byLocale = [];
        foreach ($locales->locales as $locale) {
            $byLocale[$locale] = $this->translations->map($ordered, $locale);
        }

        $words = [];
        foreach ($ordered as $row) {
            $translations = [];
            foreach ($byLocale as $locale => $texts) {
                $translations[$locale] = $texts[$row->id] ?? $row->translation;
            }
            $phrase = Phrase::isPhraseWord($row);
            $words[] = new MaterialWord($row->id, $row->lesson_id, $row->word, $row->translation, $row->audio_path, $translations, $row->example, $row->lexeme_id === null ? null : (int) $row->lexeme_id, $phrase, $phrase ? Phrase::gapOf($row->getAttribute('meta')) : null);
        }

        return $words;
    }

    /**
     * The pool of a stop (public for the tests of the composition).
     *
     * @throws GameException stop_locked | game_not_enough_material
     */
    public function poolForStop(Learner $learner, Course $course, Lesson $lesson, Stage $stage, LocaleSet $locales, string $seed, RunLimits $limits): RunPool
    {
        $lessonScope = new MaterialScope($course, $lesson);
        $words = $this->material->introducedWords($lessonScope, $learner, $locales);
        if ($words === []) {
            throw GameException::stopLocked();
        }

        $widened = false;
        $stageScope = null;
        if (count($words) < $limits->minElements) {
            $stageScope = MaterialScope::forStage($course, $stage);
            $words = $this->material->introducedWords($stageScope, $learner, $locales);
            $widened = true;
            if (count($words) < $limits->minElements) {
                throw GameException::notEnoughMaterial(count($words), $limits->minElements, 'no_words');
            }
        }

        $authored = $limits->withAuthored && $limits->authoredMax > 0
            ? $this->authoredCandidates($learner, $course, $lessonScope, $stageScope, $locales, $seed, $limits->authoredMax)
            : [];

        $poolWords = array_map(fn (MaterialWord $word): RunPoolWord => $this->poolWord($word, $locales, RunPoolWord::TIER_POOL), $words);

        return new RunPool($locales, $poolWords, $authored, $this->distractors($course, $words, $locales, $lesson->id), $widened, $this->publicDistractors($course, $locales));
    }

    /**
     * Up to `$max` authored tasks of the lesson (then of the city), no more than one dictation, in the order of the seed, built.
     *
     * @return list<AuthoredCandidate>
     */
    private function authoredCandidates(Learner $learner, Course $course, MaterialScope $lessonScope, ?MaterialScope $stageScope, LocaleSet $locales, string $seed, int $max): array
    {
        /** @var array<int, array{0: PracticeItemType, 1: PracticeItemVersion}> $byItem */
        $byItem = [];
        foreach ([$lessonScope, $stageScope] as $scope) {
            if ($scope === null) {
                continue;
            }
            // Only the types the run was designed for (docs/18 §12): the newer ones (word form, find the mistake) are not a task of the game yet.
            foreach (PracticeItemType::inGame() as $type) {
                foreach ($this->material->eligibleItems($scope, $type, $learner) as $version) {
                    $byItem[$version->item_id] ??= [$type, $version];
                }
            }
        }
        if ($byItem === []) {
            return [];
        }

        $chosen = [];
        $dictations = 0;
        foreach (SeededShuffle::apply(array_values($byItem), $seed, 'authored') as [$type, $version]) {
            if ($type === PracticeItemType::Dictation) {
                if ($dictations >= 1) {
                    continue;
                }
                $dictations++;
            }
            $chosen[$type->value][] = $version;
            if (count($chosen, COUNT_RECURSIVE) - count($chosen) >= $max) {
                break;
            }
        }

        $built = $this->authored->buildAuthored($course, $learner, $locales, $seed, $chosen);
        $order = [];
        foreach ($chosen as $versions) {
            foreach ($versions as $version) {
                $order[$version->item_id] = count($order);
            }
        }
        usort($built, static fn (AuthoredCandidate $a, AuthoredCandidate $b): int => ($order[$a->itemId] ?? 0) <=> ($order[$b->itemId] ?? 0));

        return $built;
    }

    /**
     * The distractors of the course (docs/18 §12.3.1) in one query: up to `distractor_pool` active words of the course outside the
     * pool (tier 1), with their translations.
     *
     * They are the nearest to the lesson of the run (`$anchorLessonId`, by default the lesson of the middle word of the
     * pool) in the order of the course - by `stages.number`, then `lessons.number`, both sides - and not the first of the course by id:
     * in a late lesson the first words of the course are not what the learner has just met. The set is a function of the pool and the
     * course, so the composition stays a pure function of the pool and the seed.
     *
     * @param  list<MaterialWord>  $pool
     * @return list<RunPoolWord>
     */
    private function distractors(Course $course, array $pool, LocaleSet $locales, ?int $anchorLessonId = null): array
    {
        $limit = self::distractorLimit();
        if ($limit === 0) {
            return [];
        }
        $poolIds = array_map(static fn (MaterialWord $w): int => $w->id, $pool);

        $ownCourse = $this->distractorQuery()->where('stages.course_id', $course->id)->whereNotIn('words.id', $poolIds)->limit($limit);
        $anchorLessonId ??= $pool === [] ? null : $pool[intdiv(count($pool), 2)]->lessonId;
        if ($anchorLessonId !== null) {
            $ownCourse->reorder()
                ->join('lessons as anchor_lessons', fn (JoinClause $join) => $join->where('anchor_lessons.id', '=', $anchorLessonId))
                ->join('stages as anchor_stages', 'anchor_stages.id', '=', 'anchor_lessons.stage_id')
                ->orderByRaw('ABS((stages.number - anchor_stages.number) * 100000 + (lessons.number - anchor_lessons.number)) asc')
                ->orderBy('words.id');
        }

        /** @var list<Word> $rows */
        $rows = $ownCourse->get()->all();

        return $this->distractorWords($rows, $locales, RunPoolWord::TIER_COURSE);
    }

    /**
     * The distractors of the public courses of the platform (tier 2), not read until the composer asks for them
     * ({@see PublicDistractors}): up to `distractor_pool` words of the shared pool of the kind of the run's course (docs/35 §3.3 c: a
     * course of phrases borrows phrases, any other course words) outside the course itself, with their translations. The pool
     * ({@see PlatformDistractorPool}) is a cached list, the same for every run: no statement of its own on a hit.
     *
     * As a branch of the query of the course it read every word of every public course at the start of every run - 31-33 ms at 60k
     * public words - for a tier the composer hardly ever reaches (docs/38, «Дополнение: варианты ответа»).
     */
    private function publicDistractors(Course $course, LocaleSet $locales): ?PublicDistractors
    {
        $limit = self::distractorLimit();
        if ($limit === 0) {
            return null;
        }

        return new PublicDistractors(function () use ($course, $locales, $limit): array {
            $rows = [];
            foreach ($this->platform->nearest(Phrase::isPhraseCourse($course->exam_tag), $limit, exceptCourseId: (int) $course->id) as $row) {
                $rows[] = (new Word)->forceFill($row);
            }

            return $this->distractorWords($rows, $locales, RunPoolWord::TIER_PUBLIC);
        });
    }

    private static function distractorLimit(): int
    {
        return max(0, (int) config('game.run.distractor_pool', 40));
    }

    /**
     * @param  list<Word>  $rows
     * @return list<RunPoolWord>
     */
    private function distractorWords(array $rows, LocaleSet $locales, int $tier): array
    {
        if ($rows === []) {
            return [];
        }

        $byLocale = [];
        foreach ($locales->locales as $locale) {
            $byLocale[$locale] = $this->translations->map($rows, $locale);
        }

        $distractors = [];
        foreach ($rows as $row) {
            $translations = [];
            foreach ($byLocale as $locale => $texts) {
                $translations[$locale] = $texts[$row->id] ?? $row->translation;
            }
            $word = new MaterialWord($row->id, $row->lesson_id, $row->word, $row->translation, $row->audio_path, $translations, $row->example, phrase: Phrase::isPhraseWord($row));
            $distractors[] = $this->poolWord($word, $locales, $tier);
        }

        return $distractors;
    }

    /** @return Builder<Word> */
    private function distractorQuery(): Builder
    {
        return Word::query()
            ->select('words.id', 'words.lesson_id', 'words.word', 'words.translation', 'words.audio_path', 'words.example', 'words.part_of_speech', 'stages.course_id')
            ->join('lessons', 'lessons.id', '=', 'words.lesson_id')
            ->join('stages', 'stages.id', '=', 'lessons.stage_id')
            ->where('words.is_active', true)
            ->orderBy('words.id');
    }

    /** The facts of a word the composer decides by (docs/18 §12.3.1). */
    private function poolWord(MaterialWord $word, LocaleSet $locales, int $tier): RunPoolWord
    {
        // The recording of the CURRENT text of the word only (the test the dictation makes): an older clip is not this word's.
        $path = $this->wordAudio->pathFor($word->word);
        $audio = $path !== null && $word->audioPath === $path ? $path : null;

        // A phrase is masked in itself, by its key word (docs/35 §3.3 b, e); a word in its example.
        $gap = $word->phrase ? $this->gaps->inPhrase($word->word, $word->phraseGap) : $this->gaps->fromText($word->word, $word->example);

        return new RunPoolWord($word, $audio, $gap, PairsMode::candidate($word, $locales), $tier);
    }
}
