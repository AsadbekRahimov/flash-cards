<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Engagement\Enums\LeagueMonthStatus;
use App\Domain\Engagement\Enums\LeagueWeekStatus;
use App\Domain\Engagement\Services\Scoring\ScoreRules;
use App\Domain\Learners\Support\StoredDate;
use App\Models\AuditLog;
use App\Models\LeagueMonth;
use App\Models\LeagueWeek;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * `leagues:set-period-version {week|month} {starts_on} {1|2}` - the rollback of the word points mid-period (docs/44 §5, T10).
 *
 * A period counts by the version written into its own row (`league_weeks` / `league_months.rules_version`, never changed by the code).
 * The only way back from v2 to v1 inside an OPEN period is this command: one UPDATE of that row, and the table of the period reads
 * `learner_daily_stats` again (which is written all the time). Nothing else is touched: `learner_score_periods` and the rows of the days
 * stay as they are (the v1 table does not read them). An audit row (`leagues.period_version_set`) records who-what-when (no user: the console).
 *
 * Refused: a period without a row, a period that is not open (a closed week / month is final), the version it already has, a version the
 * configuration does not know (2 needs a valid `leagues.scoring.versions.2`). `--dry-run` prints the change without writing it.
 */
final class LeagueSetPeriodVersion extends Command
{
    public const ACTION = 'leagues.period_version_set';

    protected $signature = 'leagues:set-period-version {period : week|month} {starts_on : the first day of the period, Y-m-d} {version : 1|2} {--dry-run : show the change, write nothing}';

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

        $result = DB::transaction(function () use ($period, $startsOn, $to): array|string {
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
            if ($this->option('dry-run')) {
                return ['from' => $from, 'id' => $row->id, 'written' => false];
            }

            $row->forceFill(['rules_version' => $to])->save();
            AuditLog::query()->create([
                'user_id' => null,
                'action' => self::ACTION,
                'entity_type' => $row::class,
                'entity_id' => $row->id,
                'meta' => ['period' => $period, 'starts_on' => $startsOn, 'from' => $from, 'to' => $to],
            ]);

            return ['from' => $from, 'id' => $row->id, 'written' => true];
        });

        if (is_string($result)) {
            $this->error($result);

            return self::FAILURE;
        }

        $this->info(($result['written'] ? '' : '[dry-run] ')."The {$period} {$startsOn}: v{$result['from']} -> v{$to}".($result['written'] ? '.' : ' (nothing written).'));
        if ($result['written'] && $to === 1) {
            $this->line('`learner_score_periods` and the rows of the days are untouched: the table of the period now reads `learner_daily_stats`.');
        }

        return self::SUCCESS;
    }
}
