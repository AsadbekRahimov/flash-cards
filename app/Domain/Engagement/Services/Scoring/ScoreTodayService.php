<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Services\Scoring;

use App\Domain\Billing\Enums\Plan;
use App\Domain\Engagement\DTO\ScoreToday;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScorePeriod;
use App\Domain\Engagement\Enums\ScoringMode;
use App\Domain\Learners\Support\StoredDate;
use App\Domain\Learning\DTO\ScoreDayCount;
use App\Domain\Operations\Support\ScalarBatch;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * "Today N of 100" of the "Today" screen (docs/32 §8.2, `GET /today.score_today`): the learner's rating day (league zone) from its row
 * of `learner_score_days`, read by the unique `(learner_id, rating_day)` - WITHOUT a statement of its own: {@see addScalars()} puts
 * the reads into the screen's ONE statement of scalars ({@see ScalarBatch}, docs/19 K10), {@see fromScalars()} reads them back.
 *
 *   score_day   the day row as one string (`week_version:week_category:week_points:week_new:week_review:month_version:…`): one
 *               index probe instead of ten;
 *   score_tw / score_tm / score_ta   the three numbers under the day (docs/44 §4): the sum of the points of the week (Monday to Sunday,
 *               days of a week on v2), of the month (days of a month on v2) and of all the days of a month on v2 - each a subquery by the
 *               unique `(learner_id, rating_day)`: at most 7, 31 and ~365 rows a year of the learner's own;
 *   score_wp / score_mp   `rules_version:category` of the learner's week / month (`learner_score_periods`, primary key) - the
 *               category is fixed by the first credit of the period, so a day without a credit yet shows the cap of that category;
 *   score_wv / score_mv   `rules_version` of the week / month row (unique `starts_on`) - the version before the learner's first
 *               credit of the period (no period row yet); neither row yet - the version that row will get ({@see ScoreRules::versionFor()}).
 *
 * Nothing is added outside `live` (no statement, no subquery): `off` and `shadow` show nothing, and neither does a day whose two counts
 * are still on v1 (`live` before the start).
 */
#[Scoped]
final class ScoreTodayService
{
    private const DAY_COLUMNS = [
        'week_version', 'week_category', 'week_points', 'week_new', 'week_review', 'week_practice', 'week_practice_sessions',
        'month_version', 'month_category', 'month_points', 'month_new', 'month_review', 'month_practice', 'month_practice_sessions',
    ];

    public function __construct(private readonly ScoreRules $rules) {}

    /** Whether the block can be shown at all (the mode is `live`). */
    public function shows(): bool
    {
        return $this->rules->mode() === ScoringMode::Live;
    }

    /** Adds the reads of the rating day to the caller's statement; false (nothing added) outside `live`. */
    public function addScalars(ScalarBatch $batch, int $learnerId, CarbonImmutable $now): bool
    {
        if (! $this->shows()) {
            return false;
        }

        $day = $this->rules->ratingDay($now);
        $week = $this->rules->periodStart(ScorePeriod::Week, $day)->toDateString();
        $month = $this->rules->periodStart(ScorePeriod::Month, $day)->toDateString();

        // A plain concatenation of the columns of one row (no input in it): `||` is the same operator on PostgreSQL and SQLite.
        $batch->value('score_day', DB::table('learner_score_days')
            ->selectRaw(implode(" || ':' || ", self::DAY_COLUMNS))
            ->where('learner_id', $learnerId)
            ->where('rating_day', StoredDate::of($day->toDateString())));
        foreach (['score_wp' => [ScorePeriod::Week, $week], 'score_mp' => [ScorePeriod::Month, $month]] as $alias => [$period, $startsOn]) {
            $batch->value($alias, DB::table('learner_score_periods')
                ->selectRaw("rules_version || ':' || category")
                ->where('learner_id', $learnerId)
                ->where('period', $period->value)
                ->where('starts_on', StoredDate::of($startsOn)));
        }
        $days = DB::table('learner_score_days')->where('learner_id', $learnerId);
        $batch->value('score_tw', (clone $days)->selectRaw('coalesce(sum(week_points), 0)')
            ->whereBetween('rating_day', [StoredDate::of($week), StoredDate::of($this->rules->periodStart(ScorePeriod::Week, $day)->addDays(6)->toDateString())])
            ->where('week_version', '>=', 2));
        $batch->value('score_tm', (clone $days)->selectRaw('coalesce(sum(month_points), 0)')
            ->whereBetween('rating_day', [StoredDate::of($month), StoredDate::of($day->startOfMonth()->endOfMonth()->toDateString())])
            ->where('month_version', '>=', 2));
        $batch->value('score_ta', (clone $days)->selectRaw('coalesce(sum(month_points), 0)')->where('month_version', '>=', 2));
        $batch->value('score_wv', DB::table('league_weeks')->select('rules_version')->where('starts_on', StoredDate::of($week)));
        $batch->value('score_mv', DB::table('league_months')->select('rules_version')->where('starts_on', StoredDate::of($month)));

        return true;
    }

    /**
     * The block from the row of {@see addScalars()}; null when nothing was added or both counts of the day are on v1.
     *
     * @param  array<string, mixed>  $scalars
     * @param  Plan  $plan  the learner's plan now: the category of a period not fixed yet (the first credit fixes this one)
     */
    public function fromScalars(array $scalars, Plan $plan, CarbonImmutable $now): ?ScoreToday
    {
        if (! array_key_exists('score_day', $scalars)) {
            return null;
        }

        $day = $this->rules->ratingDay($now);
        $byPlan = ScoreCategory::fromPlan($plan);
        $row = self::parts($scalars['score_day'] ?? null, count(self::DAY_COLUMNS));

        if ($row !== null) {
            $week = $this->count((int) $row[0], ScoreCategory::tryFrom($row[1]) ?? $byPlan, (int) $row[2], (int) $row[3], (int) $row[4], (int) $row[5], (int) $row[6]);
            $month = $this->count((int) $row[7], ScoreCategory::tryFrom($row[8]) ?? $byPlan, (int) $row[9], (int) $row[10], (int) $row[11], (int) $row[12], (int) $row[13]);
        } else {
            $week = $this->emptyCount($scalars['score_wp'] ?? null, $scalars['score_wv'] ?? null, ScorePeriod::Week, $day, $byPlan);
            $month = $this->emptyCount($scalars['score_mp'] ?? null, $scalars['score_mv'] ?? null, ScorePeriod::Month, $day, $byPlan);
        }

        if ($week->version < 2 && $month->version < 2) {
            return null;
        }

        return new ScoreToday($week, $month, $day->addDay(), $this->totals($scalars, $week, $month));
    }

    /**
     * The three numbers (docs/44 §4): `week` / `month` null while their count is on v1 (the month of December before the first of January),
     * `all_time` null until a day of a month on v2 exists; `counted_since` - the first day of the first month on v2 ({@see ScoreRules::allTimeStart()}), null when there is none.
     *
     * @param  array<string, mixed>  $scalars
     * @return array{week: int|null, month: int|null, all_time: int|null, counted_since: string|null}|null
     */
    private function totals(array $scalars, ScoreDayCount $week, ScoreDayCount $month): ?array
    {
        if (! array_key_exists('score_tw', $scalars)) {
            return null;
        }
        $allTime = (int) ($scalars['score_ta'] ?? 0);

        return [
            'week' => $week->version >= 2 ? (int) $scalars['score_tw'] : null,
            'month' => $month->version >= 2 ? (int) ($scalars['score_tm'] ?? 0) : null,
            'all_time' => $month->version >= 2 || $allTime > 0 ? $allTime : null,
            'counted_since' => $this->rules->allTimeStart(),
        ];
    }

    /** One count of the day under the limits of its version (a v1 count has none). */
    public function count(int $version, ScoreCategory $category, int $points, int $new, int $review, int $practice = 0, int $practiceSessions = 0): ScoreDayCount
    {
        $limits = $version >= 2 ? $this->rules->version($version)?->limitsFor($category) : null;

        return new ScoreDayCount($category, $version, $points, $limits?->dayCap, $new, $limits?->new, $review, $limits?->review, $practice, $practiceSessions, $limits?->practiceSessions, $limits?->practicePerSession);
    }

    /** A count of a day without a row: the period's fixed category and version, else the period row's version and the plan. */
    private function emptyCount(mixed $period, mixed $periodRow, ScorePeriod $kind, CarbonImmutable $day, ScoreCategory $byPlan): ScoreDayCount
    {
        $fixed = self::parts($period, 2);
        if ($fixed !== null) {
            return $this->count((int) $fixed[0], ScoreCategory::tryFrom($fixed[1]) ?? $byPlan, 0, 0, 0);
        }

        $version = is_numeric($periodRow) ? (int) $periodRow : $this->rules->versionFor($this->rules->periodStart($kind, $day));

        return $this->count($version, $byPlan, 0, 0, 0);
    }

    /** @return list<string>|null the `:`-separated parts of a concatenated scalar, null unless there are exactly `$n` */
    private static function parts(mixed $value, int $n): ?array
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $parts = explode(':', $value);

        return count($parts) === $n ? $parts : null;
    }
}
