<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Broadcasts\Services\BroadcastDeliverySender;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Bus\UniqueLock;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One link of an announcement's broadcast chain (docs/41 §4.4), the twin of {@see SendPollBatchJob}: leases a batch of the
 * broadcast's pending deliveries and sends them ({@see BroadcastDeliverySender::sendBatch()}), then queues its successor while
 * there may be work left. `broadcasts.workers` chains run per broadcast ({@see BroadcastLauncher::startWorkers()}), each in its own
 * SLOT; a chain ends when it finds nothing to lease.
 *
 * Unique per (broadcast, slot) until processing ({@see enqueue()}): the lock is taken when a job of the slot is queued - by the
 * launch, by the predecessor (also with a delay) or by `broadcasts:sweep` - and released when a worker picks the job up, so a slot
 * holds at most ONE queued job however long the queue `low` is; a chain that died holds no lock and is restarted by the sweep. The
 * lock lives the job's delay + {@see LOCK_SECONDS}. The job carries only the broadcast id. Attempts are unlimited (`tries = 0`): a
 * transport error is retried with `backoff`, capped by `maxExceptions`; the broadcast has a deadline of `broadcasts.ttl_hours` from
 * the launch (`retryUntil` an hour after it).
 */
final class SendBroadcastBatchJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const LOCK_SECONDS = 3600;

    public int $tries = 0;

    public int $maxExceptions = 3;

    public int $backoff = 60;

    public int $slot = 0;

    public function __construct(public readonly int $broadcastId, public readonly int $notAfter, int $slot = 0)
    {
        $this->slot = $slot;
        $this->onQueue((string) config('broadcasts.queue', 'low'));
    }

    /** Queues the job of a slot unless one is waiting already (the unique lock). True = queued. */
    public static function enqueue(int $broadcastId, int $notAfter, int $slot = 0, int $delaySeconds = 0): bool
    {
        $job = new self($broadcastId, $notAfter, $slot);
        if ($delaySeconds > 0) {
            $job->delay($delaySeconds);
        }

        $lock = new UniqueLock(app(Cache::class));
        if (! $lock->acquire($job)) {
            return false;
        }

        try {
            app(Dispatcher::class)->dispatch($job);
        } catch (Throwable $e) {
            $lock->release($job);

            throw $e;
        }

        return true;
    }

    /** The end of the broadcast launched at `$launchedAt`. */
    public static function deadline(CarbonImmutable $launchedAt): CarbonImmutable
    {
        return $launchedAt->addHours(max(1, (int) config('broadcasts.ttl_hours', 24)));
    }

    public function uniqueId(): string
    {
        return $this->broadcastId.':'.$this->slot;
    }

    public function uniqueFor(): int
    {
        $delay = $this->delay;
        $seconds = match (true) {
            is_int($delay) => $delay,
            $delay instanceof DateTimeInterface => max(0, $delay->getTimestamp() - time()),
            default => 0,
        };

        return max(0, $seconds) + self::LOCK_SECONDS;
    }

    public function retryUntil(): DateTimeInterface
    {
        return CarbonImmutable::createFromTimestamp($this->notAfter)->addHour();
    }

    public function handle(BroadcastDeliverySender $sender): void
    {
        $outcome = $sender->sendBatch($this->broadcastId, max(1, (int) config('broadcasts.batch_seconds', 30)));

        if ($outcome->more) {
            self::enqueue($this->broadcastId, $this->notAfter, $this->slot, $outcome->delaySeconds);
        }
    }
}
