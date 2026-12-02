<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Engagement\Enums\LeagueMonthStatus;
use App\Domain\Engagement\Enums\LeagueWeekStatus;
use App\Domain\Engagement\Enums\ScoringMode;
use App\Domain\Engagement\Services\LeagueService;
use App\Domain\Engagement\Services\MonthlyRatingService;
use App\Domain\Engagement\Services\Scoring\ScoreRules;
use App\Domain\Learners\Support\StoredDate;
use App\Domain\Operations\Support\PureCache;
use App\Models\AuditLog;
use App\Models\LeagueGroup;
use App\Models\LeagueMonth;
use App\Models\LeagueMonthScore;
use App\Models\LeagueWeek;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * `leagues:set-period-version {week|month} {starts_on} {1|2}` - the rollback of the word points mid-period (docs/44 §5, T10).
 *
 * A period counts by the version written into its own row (`league_weeks` / `league_months.rules_version`, never changed by the code).
 * The only way back from v2 to v1 inside an OPEN period is this command: one UPDATE of that row, and the table of the period reads
 * `learner_daily_stats` again (which is written all the time). `learner_score_periods` and the rows of the days stay as they are (the v1
 * table does not read them); what the v2 table had materialised is dropped so that it cannot be read as v1:
 *   - a week: the cached standings of every group of the week (both keys, `league:standings:v2|v3:{group}`, docs/19 §3);
 *   - a month: the rows of `league_month_scores` of the month (v2 sums with their categories - the v1 refresh would leave the rows of the
 *     learners without a day of statistics untouched) and the cached tops; `leagues:refresh-month --full` rebuilds them from the
 *     statistics (said in the output).
 * An audit row (`leagues.period_version_set`) records what-when (no user: the console).
 *
 * Refused: a period without a row, a period that is not open (a closed week / month is final), the version it already has, a version the
 * configuration does not know, and the way UP (v1 → v2) without `--force`: the learners of that period have their category and version
 * fixed as v1 (`learner_score_periods`, the day rows), every day written so far has 0 v2 points - the v2 table would be empty and stay so
 * for them. With `--force` the row is switched anyway (a period nobody has credited yet). A rollback while `leagues.scoring.mode` is
 * still `live` is written with a warning: the v2 credits go on being recorded (0 points in a v1 period), set the mode as well.
 * `--dry-run` prints the change without writing it.
 */
final class LeagueSetPeriodVersion extends Command
{
    public const ACTION = 'leagues.period_version_set';

    protected $signature = 'leagues:set-period-version {period : week|month} {starts_on : the first day of the period, Y-m-d} {version : 1|2} {--dry-run : show the change, write nothing} {--force : allow the way up (1 → 2) of a period that is open}';

    protected $description = 'Set the word-points rules version of an OPEN week / month (rollback of the scoring mid-period, docs/44 §5)';

    public function handle(ScoreRules $rules): int
    {
        $period = (string) $this->argument('period');
        $startsOn = (string) $this->argument('starts_on');
        $version = (string) $this->argument('version');

        if (! in_array($period, ['week', 'month'], true)) {
            $this->error('The period is `week` or `month`.');

            return self::FAILURE;
        }
        if (! in_array($version, ['1', '2'], true)) {
            $this->error('The version is 1 or 2.');

            return self::FAILURE;
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $startsOn) !== 1 || ! checkdate((int) substr($startsOn, 5, 2), (int) substr($startsOn, 8, 2), (int) substr($startsOn, 0, 4))) {
            $this->error('The date is Y-m-d.');

            return self::FAILURE;
        }
        $to = (int) $version;
        if ($to >= 2 && $rules->version($to) === null) {
            $this->error("The configuration has no valid rules v{$to}.");

            return self::FAILURE;
        }
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        $result = DB::transaction(function () use ($period, $startsOn, $to, $dryRun, $force): array|string {
            $query = $period === 'week' ? LeagueWeek::query() : LeagueMonth::query();
            /** @var LeagueWeek|LeagueMonth|null $row */
            $row = $query->where('starts_on', StoredDate::of($startsOn))->lockForUpdate()->first();
            if ($row === null) {
                return "No {$period} starting on {$startsOn}.";
            }
            $open = $period === 'week' ? LeagueWeekStatus::Open->value : LeagueMonthStatus::Open->value;
            if ($row->status !== $open) {
                return "The {$period} {$startsOn} is {$row->status}, not open: it is final.";
            }
            $from = (int) $row->rules_version;
            if ($from === $to) {
                return "The {$period} {$startsOn} counts by v{$to} already.";
            }
            if ($to > $from && ! $force) {
                return "The {$period} {$startsOn} is open on v{$from}: the way up to v{$to} is refused - the learners credited so far have their "
                    ."category and version fixed as v{$from} (learner_score_periods, the rows of the days hold 0 v{$to} points), the v{$to} table "
                    .'would be empty for them until the next period. A version starts with a period (LEAGUES_SCORING_V2_STARTS_ON); --force switches the row anyway.';
            }
            if ($dryRun) {
                return ['from' => $from, 'id' => $row->id, 'written' => false, 'dropped' => 0];
            }

            $row->forceFill(['rules_version' => $to])->save();
            $dropped = 0;
            if ($row instanceof LeagueMonth && $to === 1) {
                // The v2 sums of the month: the v1 refresh rebuilds a row from the day statistics, but a learner without a day of
                // statistics would keep the v2 one - and it would be read as v1. Drop them all; `leagues:refresh-month --full` rebuilds.
                $dropped = LeagueMonthScore::query()->where('league_month_id', $row->id)->delete();
            }
            AuditLog::query()->create([
                'user_id' => null,
                'action' => self::ACTION,
                'entity_type' => $row::class,
                'entity_id' => $row->id,
                'meta' => ['period' => $period, 'starts_on' => $startsOn, 'from' => $from, 'to' => $to, 'forced' => $force, 'month_scores_dropped' => $dropped],
            ]);

            return ['from' => $from, 'id' => $row->id, 'written' => true, 'dropped' => $dropped];
        });

        if (is_string($result)) {
            $this->error($result);

            return self::FAILURE;
        }

        if ($result['written']) {
            $this->forgetCaches($period, (int) $result['id'], (int) $result['from']);
        }

        $this->info(($result['written'] ? '' : '[dry-run] ')."The {$period} {$startsOn}: v{$result['from']} -> v{$to}".($result['written'] ? '.' : ' (nothing written).'));
        if ($result['written'] && $to === 1) {
            $this->line('`learner_score_periods` and the rows of the days are untouched: the table of the period now reads `learner_daily_stats`.');
            if ($period === 'month') {
                $this->line("{$result['dropped']} rows of league_month_scores dropped and the cached tops forgotten.");
                $this->line('Run `php artisan leagues:refresh-month --full` to rebuild the month from the statistics.');
            } else {
                $this->line('The cached standings of the groups of the week are forgotten.');
            }
            if ($rules->mode() === ScoringMode::Live) {
                $this->warn('leagues.scoring.mode is still `live`: the v2 credits go on being recorded (0 points in a v1 period). Set LEAGUES_SCORING_MODE=off (or shadow) too, then config:cache and restart the workers.');
            }
        }

        return self::SUCCESS;
    }

    /** The materialised reads of the period under its old version (docs/19 §3: the meaning of the value changed). */
    private function forgetCaches(string $period, int $id, int $from): void
    {
        if ($period === 'month') {
            PureCache::forgetMany(MonthlyRatingService::topKeys($id));

            return;
        }

        $keys = [];
        foreach (LeagueGroup::query()->where('league_week_id', $id)->pluck('id') as $groupId) {
            $keys[] = LeagueService::cacheKey((int) $groupId, $from);
            $keys[] = LeagueService::cacheKey((int) $groupId, $from >= 2 ? 1 : 2);
        }
        if ($keys !== []) {
            PureCache::forgetMany($keys);
        }
    }
}
