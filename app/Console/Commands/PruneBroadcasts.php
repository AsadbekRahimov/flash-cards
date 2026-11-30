<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Broadcasts\Services\BroadcastPruner;
use Illuminate\Console\Command;

/**
 * Deletes the delivery rows of announcements finished or stopped longer ago than `broadcasts.retention_days` (docs/41 §2.8,
 * {@see BroadcastPruner}); the totals stay on the broadcast. Then the pictures of `broadcasts/` no broadcast refers to, older than a day.
 *
 * Scheduled daily; a repeated or parallel run deletes nothing twice.
 */
final class PruneBroadcasts extends Command
{
    /** @var string */
    protected $signature = 'broadcasts:prune';

    /** @var string */
    protected $description = 'Delete the delivery rows of announcements kept longer than the retention period.';

    public function handle(BroadcastPruner $pruner): int
    {
        $out = $pruner->prune();

        $this->info(sprintf('Broadcasts pruned: %d (deliveries %d)', $out['broadcasts'], $out['deliveries']));
        $this->info(sprintf('Orphaned broadcast pictures deleted: %d', $pruner->pruneOrphanImages()));

        return self::SUCCESS;
    }
}
