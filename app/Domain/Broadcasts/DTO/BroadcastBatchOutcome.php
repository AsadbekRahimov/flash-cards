<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\DTO;

use App\Domain\Broadcasts\Services\BroadcastDeliverySender;

/**
 * What one {@see BroadcastDeliverySender::sendBatch()} did. `more` = the job queues a successor after `delaySeconds` (the batch
 * stopped early: budget spent, no slot, a 429, or the batch is done and rows may be left); false = nothing left for this chain.
 */
final readonly class BroadcastBatchOutcome
{
    public function __construct(
        public int $sent = 0,
        public int $skipped = 0,
        public int $forbidden = 0,
        public int $failed = 0,
        public int $unknown = 0,
        public int $released = 0,
        /** Rows of groups refused by the group's own flood limit (429), left with a lease until `retry_after`. */
        public int $parked = 0,
        public bool $more = false,
        public int $delaySeconds = 0,
    ) {}

    /** @return array{sent: int, skipped: int, forbidden: int, failed: int, unknown: int, released: int, parked: int, more: bool, delay: int} */
    public function toArray(): array
    {
        return [
            'sent' => $this->sent,
            'skipped' => $this->skipped,
            'forbidden' => $this->forbidden,
            'failed' => $this->failed,
            'unknown' => $this->unknown,
            'released' => $this->released,
            'parked' => $this->parked,
            'more' => $this->more,
            'delay' => $this->delaySeconds,
        ];
    }
}
