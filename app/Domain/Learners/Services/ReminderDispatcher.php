<?php

declare(strict_types=1);

namespace App\Domain\Learners\Services;

use App\Domain\Learners\DTO\ReminderDispatchReport;
use App\Jobs\Middleware\ThrottleTelegramOutbound;
use App\Jobs\SendLearnerReminderJob;
use App\Models\Learner;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Turns `learners.next_reminder_at` into reminder jobs (docs/12 §7.5, docs/06 §6).
 * Runs every 15 minutes (`reminders:dispatch`, `withoutOverlapping`), but is
 * written so that two instances running at once — or the same minute replayed —
 * cannot remind anyone twice:
 *
 *  - selection: `next_reminder_at <= now AND dm_blocked_at IS NULL AND blocked_at IS NULL
 *    AND deleted_at IS NULL`, chunked by id — the predicate the partial index
 *    `learners_next_reminder_at_idx` (PostgreSQL) is built for (the planner may still prefer
 *    another plan on a small table);
 *  - claim: one conditional `UPDATE ... SET next_reminder_at = <next occurrence>
 *    WHERE id = ? AND next_reminder_at = <the value we read>`. Only the instance whose
 *    UPDATE affected a row dispatches the job; the loser sees 0 rows and skips. The
 *    pointer moves BEFORE the job is queued, so a crash in between loses one day's
 *    reminder rather than doubling it. The next occurrence is computed from `now`,
 *    not from the stale value, so a scheduler that was down for days catches up in
 *    one run instead of firing once per missed day;
 *  - staleness: a claim older than `learning.reminders.max_delay_minutes` is not
 *    sent (the time of day is wrong by then) — the pointer still moves;
 *  - spread: the n-th job of a run is delayed by floor(n / send_rate_per_second) seconds
 *    (at most 14 minutes, see {@see delaySeconds()}) and goes to the `default` queue;
 *  - cap: a run claims no more than `send_rate × 14 min` jobs that it queues ({@see runCap()}); the
 *    rest stays due (pointer untouched) and is picked up by the next run, `max_delay_minutes` drops
 *    those that waited too long. Together with the bot-wide send budget the jobs also take
 *    ({@see ThrottleTelegramOutbound}) a peak cannot grow an unbounded backlog;
 *  - the job holds the second idempotency level (`notifications_log`, see
 *    {@see ReminderSender});
 *  - the wording of the day after a lesson (docs/31 §5б): one statement per chunk ({@see ReviewScoreHint::learnerIds()}, none
 *    while the word points are off) marks the jobs whose reminder may say "yesterday's words earn points".
 *
 * Backfill: learners who have a `reminder_time` but no `next_reminder_at` (rows created
 * before {@see LearnerRegistrar} started scheduling at creation, imports) get one here,
 * capped per run. Learners with `dm_blocked_at`, `blocked_at` or soft-deleted are left
 * alone — they are not reminded anyway. Whether the onboarding is finished does not
 * matter: §7.5 reminds a learner created from a group too; the first 403 marks them
 * `dm_blocked_at` and that is the end of it until they write to the bot.
 *
 * Dead accounts (docs/34 §4в п. 6, B7: `dm_blocked_reason` = `user_deactivated` / `chat_not_found`) keep no
 * pointer at all: `DmReachability` clears `next_reminder_at` when it closes such a DM, and neither the
 * selection nor the backfill above gives it back while `dm_blocked_at` is set.
 */
#[Scoped]
final class ReminderDispatcher
{
    /** The longest a job is held back to flatten the peak (see {@see delaySeconds()}). */
    public const MAX_SPREAD_SECONDS = 14 * 60;

    public function __construct(
        private readonly LearnerClock $clock,
        private readonly ReviewScoreHint $scoreHint,
    ) {}

    public function dispatchDue(?CarbonImmutable $now = null): ReminderDispatchReport
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $report = new ReminderDispatchReport;

        $report->backfilled = $this->backfillMissing($now, $this->backfillLimit());

        $this->reminderable()
            ->whereNotNull('next_reminder_at')
            ->where('next_reminder_at', '<=', $now->format('Y-m-d H:i:s'))
            ->chunkById($this->batchSize(), function (Collection $learners) use ($now, $report): bool {
                // One statement per chunk (none while the word points are off): whose reminder may say "yesterday's words earn points".
                $hinted = $this->scoreHint->learnerIds($learners, $now);

                foreach ($learners as $learner) {
                    // Before the claim: what is not claimed stays due for the next run.
                    if ($report->queued >= $this->runCap()) {
                        $report->capped = true;

                        return false;
                    }

                    $this->claim($learner, $now, $report, isset($hinted[$learner->id]));
                }

                return true;
            });

        return $report;
    }

    /**
     * Gives a `next_reminder_at` to up to $limit learners who have a reminder time but
     * no scheduled instant yet. Conditional UPDATE (`WHERE next_reminder_at IS NULL`), so
     * two runs cannot both "backfill" a row that a parallel settings change just filled.
     */
    public function backfillMissing(?CarbonImmutable $now = null, ?int $limit = null): int
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $limit ??= $this->backfillLimit();
        $filled = 0;

        /** @var Collection<int, Learner> $learners */
        $learners = $this->reminderable()
            ->whereNotNull('reminder_time')
            ->whereNull('next_reminder_at')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        foreach ($learners as $learner) {
            $next = $this->nextOccurrence($learner, $now);
            if ($next === null) {
                continue;
            }

            $filled += Learner::query()
                ->whereKey($learner->id)
                ->whereNull('next_reminder_at')
                ->update(['next_reminder_at' => $next->format('Y-m-d H:i:s')]);
        }

        return $filled;
    }

    /**
     * Not banned and DM not known to be blocked; soft-deleted rows are excluded by the
     * model's global scope. `reminder_time` is deliberately not filtered here: a row with
     * reminders switched off but a leftover `next_reminder_at` is claimed once and repaired
     * (pointer set to NULL) so it leaves the partial index.
     *
     * @return Builder<Learner>
     */
    private function reminderable(): Builder
    {
        return Learner::query()
            ->whereNull('dm_blocked_at')
            ->whereNull('blocked_at');
    }

    private function claim(Learner $learner, CarbonImmutable $now, ReminderDispatchReport $report, bool $scoreHint = false): void
    {
        $seen = $learner->getRawOriginal('next_reminder_at');
        if (! is_string($seen) || $seen === '') {
            return;
        }

        $next = $this->nextOccurrence($learner, $now);

        $affected = Learner::query()
            ->whereKey($learner->id)
            ->where('next_reminder_at', $seen)
            ->update(['next_reminder_at' => $next?->format('Y-m-d H:i:s')]);

        if ($affected !== 1) {
            // Another dispatcher instance (or a settings change) moved it first.
            return;
        }

        if ($next === null) {
            $report->repaired++;

            return;
        }

        $report->claimed++;

        /** @var CarbonImmutable $scheduledFor */
        $scheduledFor = CarbonImmutable::parse($seen, 'UTC');

        if ($scheduledFor->addMinutes($this->maxDelayMinutes())->isBefore($now)) {
            $report->skippedStale++;

            return;
        }

        // Own `default` queue: a reminder peak must not delay the replies of the `high` (bot) queue.
        SendLearnerReminderJob::dispatch($learner->id, $scheduledFor, $scoreHint)
            ->onQueue('default')
            ->delay($this->delaySeconds($report->queued));

        $report->queued++;
    }

    /**
     * Start delay of the job number `$position` (0-based) of this run: at most
     * `send_rate_per_second` jobs start in any second, so a 19:00 peak does not hit
     * Telegram's limit at once. Capped at 14 minutes (< the 15-minute cadence and the
     * minimum `max_delay_minutes`); a run queues at most {@see runCap()} jobs, so the cap is never exceeded.
     */
    public function delaySeconds(int $position): int
    {
        return min(self::MAX_SPREAD_SECONDS, intdiv(max(0, $position), $this->sendRate()));
    }

    /** Most jobs one run queues: what the send rate can deliver within the 14-minute spread. */
    public function runCap(): int
    {
        return $this->sendRate() * self::MAX_SPREAD_SECONDS;
    }

    /** `null` when reminders are off for this learner or the stored time is unusable. */
    private function nextOccurrence(Learner $learner, CarbonImmutable $now): ?CarbonImmutable
    {
        $time = $learner->reminder_time;
        if ($time === null || $time === '') {
            return null;
        }

        try {
            return $this->clock->nextOccurrenceUtc($learner, $time, $now);
        } catch (InvalidArgumentException $e) {
            Log::warning('reminders.invalid_reminder_time', ['learner_id' => $learner->id, 'reason' => $e->getMessage()]);

            return null;
        }
    }

    private function batchSize(): int
    {
        return max(1, (int) config('learning.reminders.batch_size', 200));
    }

    private function backfillLimit(): int
    {
        return max(1, (int) config('learning.reminders.backfill_limit', 10000));
    }

    private function maxDelayMinutes(): int
    {
        return max(15, (int) config('learning.reminders.max_delay_minutes', 120));
    }

    private function sendRate(): int
    {
        return max(1, (int) config('learning.reminders.send_rate_per_second', 25));
    }
}
