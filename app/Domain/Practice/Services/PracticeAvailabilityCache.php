<?php

declare(strict_types=1);

namespace App\Domain\Practice\Services;

use App\Domain\Content\Services\CourseCatalogService;
use App\Domain\Learning\Services\NewWordFrontier;
use App\Domain\Operations\Support\PureCache;
use App\Domain\Practice\DTO\ModeAvailability;
use App\Models\Course;
use App\Models\Learner;
use App\Models\Lesson;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The report of {@see PracticeMaterialService::availability()} for the SHOWING of the practice hub (docs/19 §2.2): how much material
 * each mode has for a (learner, course, lesson, locale). Counting it reads up to 300 words with their translations and every
 * published task of the course (26-30 ms CPU, 9-10 statements), and the hub is opened far more often than the material changes.
 *
 * What is cached is the SHOWING, never the decision (docs/19 §3 rule 9): starting a session counts the material from the database
 * itself ({@see PracticeSessionService}) and refuses with the exact numbers; a stale hub can only show "available" for a mode that
 * then answers 422, or "not enough" for one that would start - for at most {@see TTL} seconds, and the version of the learner makes
 * it much shorter in the one case that matters (a learner who has just been given words sees them at once).
 *
 * Key `practice:avail:v1:{learner}:{course}:{lesson|0}:{locale}:n{learner version}:c{course version}`, the value on the evicting store
 * ({@see PureCache}): `mode value => ModeAvailability::toStoredArray()`.
 *  - the learner version (`practice:avail:ver:{learner}`, the non-evicting default store, as `entitlement:ver:{id}`: were it evicted
 *    it would fall back to 0 and a report of an old `n0` could come back) is raised by {@see bump()} after the commit of every write
 *    that adds a `word_repetitions` row of the learner - the only thing of the learner the report reads (the rows are never read
 *    for their state here: `learnedCourseWordsOutsideLesson()`, which does, is the session's, not the report's);
 *  - the course version is the one of the course tree ({@see CourseCatalogService::courseTreeVersionKey()}): words added, moved,
 *    switched off, the course's status - as {@see NewWordFrontier};
 *  - both are read BEFORE the report is computed, so a report computed from rows older than a change is written under a version
 *    nobody reads any more (rule 5).
 * What the key does not cover - a task published or unpublished, the audio of a task or a word becoming ready, a translation changed -
 * ages out with the TTL.
 *
 * Never throws: a cache that is unreachable or hung (docs/19 §4.1) degrades to counting from the database, a write that fails is
 * reported and forgotten. No state is kept in the instance (Octane).
 */
#[Scoped]
final readonly class PracticeAvailabilityCache
{
    /**
     * Ten minutes: the material of the practice is published tasks and the readiness of their audio, which change rarely and without a
     * reset from here. A stale hub is shown for 10 minutes at most; whether a session starts is decided by the database.
     */
    public const TTL = 600;

    private const KEY_PREFIX = 'practice:avail:v1:';

    private const VERSION_PREFIX = 'practice:avail:ver:';

    /**
     * The report from the cache, or `$compute()` (once) stored for the next call.
     *
     * @param  Closure(): array<string, ModeAvailability>  $compute
     * @return array<string, ModeAvailability>
     */
    public function remember(Learner $learner, Course $course, ?Lesson $lesson, string $locale, Closure $compute): array
    {
        $key = null;

        try {
            $key = $this->key($learner->id, $course->id, $lesson?->id, $locale);
            $report = $this->decode(PureCache::store()->get($key));
        } catch (Throwable $e) {
            report($e);
            $report = null;
        }

        if ($report !== null) {
            return $report;
        }

        $report = $compute();

        if ($key !== null) {
            try {
                PureCache::store()->put($key, array_map(static fn (ModeAvailability $mode): array => $mode->toStoredArray(), $report), self::TTL);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $report;
    }

    /**
     * Moves the learner to a new key: every report of theirs written before is never read again. Call it after the commit of a write
     * that adds words to the learner (`DB::afterCommit`), never inside a transaction. Does not throw.
     */
    public function bump(int $learnerId): void
    {
        try {
            Cache::increment(self::versionKey($learnerId));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function versionKey(int $learnerId): string
    {
        return self::VERSION_PREFIX.$learnerId;
    }

    /**
     * The key under the CURRENT versions: both on the default store, one `many`. Redis hands a number back as a string (rule 11).
     */
    public function key(int $learnerId, int $courseId, ?int $lessonId, string $locale): string
    {
        $learnerKey = self::versionKey($learnerId);
        $courseKey = CourseCatalogService::courseTreeVersionKey($courseId);
        $versions = Cache::many([$learnerKey, $courseKey]);

        $learnerVersion = self::toInt($versions[$learnerKey] ?? null);
        $courseVersion = self::toInt($versions[$courseKey] ?? null);

        return self::KEY_PREFIX."{$learnerId}:{$courseId}:".($lessonId ?? 0).":{$locale}:n{$learnerVersion}:c{$courseVersion}";
    }

    /** @return array<string, ModeAvailability>|null null: nothing there, or not of the expected shape */
    private function decode(mixed $cached): ?array
    {
        if (! is_array($cached) || $cached === []) {
            return null;
        }

        $report = [];
        foreach ($cached as $mode => $row) {
            $parsed = is_string($mode) && is_array($row) ? ModeAvailability::fromArray($row) : null;
            if ($parsed === null) {
                return null;
            }
            $report[$mode] = $parsed;
        }

        return $report;
    }

    private static function toInt(mixed $value): int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
    }
}
