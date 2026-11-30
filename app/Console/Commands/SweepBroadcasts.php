<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Broadcasts\Services\BroadcastSweeper;
use Illuminate\Console\Command;

/**
 * Brings what a crash left of an announcement's broadcast back on track (docs/41 §4.5, {@see BroadcastSweeper}): stuck `sending`
 * rows → `unknown`, an unfinished insert resumed, dead chains restarted, an expired or stopped broadcast cleaned up, `sending → sent`.
 *
 * Scheduled `everyFiveMinutes()->withoutOverlapping()`; a repeated or parallel run changes nothing twice.
 */
final class SweepBroadcasts extends Command
{
    /** @var string */
    protected $signature = 'broadcasts:sweep';

    /** @var string */
    protected $description = 'Repair announcement broadcasts after crashes: stuck rows, unfinished inserts, dead job chains, finished broadcasts.';

    public function handle(BroadcastSweeper $sweeper): int
    {
        $out = $sweeper->sweep();

        $this->info(sprintf(
            'Broadcasts swept: unknown %d, resumed %d, expired %d, restarted %d, skipped %d, finished %d',
            $out['unknown'], $out['resumed'], $out['expired'], $out['restarted'], $out['skipped'], $out['finished'],
        ));

        return self::SUCCESS;
    }
}
