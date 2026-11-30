<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * `broadcasts:sweep` (docs/41 §4.5), every 5 minutes, the twin of `polls:sweep`: whatever a crash left of a broadcast converges
 * here. Idempotent.
 *
 *  1. Rows stuck in `sending` longer than `broadcasts.stuck_minutes` → `unknown` (never sent again: the message may have arrived).
 *  2. A `sending` broadcast whose insert did not finish (`recipient_count` NULL, launched longer than {@see FILL_GRACE_MINUTES} ago)
 *     → the insert is resumed ({@see BroadcastLauncher::fill()}), which also starts the chains. Still unfinished at the deadline (the
 *     insert fails every time) → the broadcast is stopped ({@see BroadcastLauncher::halt()}, reason {@see REASON_EXPIRED}), reported once.
 *  3. A `sending` broadcast past its deadline → the rows still `pending` become `skipped` (`expired`).
 *  4. A `sending` broadcast with pending rows and no lease younger than `broadcasts.lease_seconds` → the chains of the slots with no
 *     job waiting in the queue start again (the job is unique per broadcast and slot until a worker picks it up).
 *  5. A broadcast stopped within the last day with rows still `pending` → `skipped` (`stopped`).
 *  6. `sending → sent` where nothing is left.
 */
#[Scoped]
final class BroadcastSweeper
{
    public const FILL_GRACE_MINUTES = 10;

    /** The stop reason (audit, `error_code` of the rows) of a broadcast whose insert never finished before its deadline. */
    public const REASON_EXPIRED = 'expired';

    public function __construct(
        private readonly BroadcastLauncher $launcher,
        private readonly BroadcastDeliverySender $sender,
    ) {}

    /** @return array{unknown: int, resumed: int, halted: int, expired: int, restarted: int, skipped: int, finished: int} */
    public function sweep(?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $out = ['unknown' => 0, 'resumed' => 0, 'halted' => 0, 'expired' => 0, 'restarted' => 0, 'skipped' => 0, 'finished' => 0];

        $out['unknown'] = DB::update(
            "UPDATE broadcast_deliveries SET status = 'unknown', error_code = 'stuck' WHERE status = 'sending' AND claimed_at < ?",
            [$now->subMinutes(max(1, (int) config('broadcasts.stuck_minutes', 15)))->format('Y-m-d H:i:s')],
        );

        $leaseEdge = $now->subSeconds(max(1, (int) config('broadcasts.lease_seconds', 300)))->format('Y-m-d H:i:s');

        foreach (Broadcast::query()->where('status', BroadcastStatus::Sending)->orderBy('id')->get() as $broadcast) {
            $launchedAt = CarbonImmutable::instance($broadcast->launched_at ?? $now)->utc();

            if ($broadcast->recipient_count === null) {
                if ($now->greaterThanOrEqualTo(SendBroadcastBatchJob::deadline($launchedAt))) {
                    // The insert never finished within the broadcast's whole span: it is not going to. Stop it, say why, once.
                    if ($this->launcher->halt($broadcast->id, self::REASON_EXPIRED, $now)) {
                        $out['halted']++;
                        report(new RuntimeException("The broadcast {$broadcast->id} stopped: its recipients were not inserted within the deadline."));
                    }

                    continue;
                }

                if ($launchedAt->lessThan($now->subMinutes(self::FILL_GRACE_MINUTES)) && $this->launcher->fill($broadcast) !== null) {
                    $out['resumed']++;
                }

                continue;
            }

            if ($now->greaterThanOrEqualTo(SendBroadcastBatchJob::deadline($launchedAt))) {
                $out['expired'] += $this->launcher->skipPending($broadcast->id, 'expired');
            } else {
                $stalled = DB::selectOne(
                    "SELECT count(*) FILTER (WHERE status = 'pending') AS pending, count(*) FILTER (WHERE claimed_at >= ?) AS live "
                    ."FROM broadcast_deliveries WHERE broadcast_id = ? AND status IN ('pending', 'sending')",
                    [$leaseEdge, $broadcast->id],
                );

                if ($stalled !== null && (int) $stalled->pending > 0 && (int) $stalled->live === 0
                    && $this->launcher->startWorkers($broadcast->id, $launchedAt) > 0
                ) {
                    $out['restarted']++;
                }
            }

            if ($this->sender->finishIfDone($broadcast->id, $now)) {
                $out['finished']++;
            }
        }

        $stopped = Broadcast::query()
            ->where('status', BroadcastStatus::Cancelled)
            ->where('finished_at', '>=', $now->subDay())
            ->pluck('id');

        foreach ($stopped as $broadcastId) {
            $out['skipped'] += $this->launcher->skipPending((int) $broadcastId, 'stopped');
        }

        return $out;
    }
}
