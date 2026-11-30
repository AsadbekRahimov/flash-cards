<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * `broadcasts:prune` (docs/41 §2.8), nightly: the delivery rows of a broadcast finished or stopped longer than
 * `broadcasts.retention_days` (180) ago go - after their totals are written into `broadcasts.totals`, so the status page keeps its
 * numbers. In chunks of `broadcasts.prune_chunk` rows: the ids of a chunk along `(broadcast_id, learner_id)`, then one DELETE by the
 * primary key, each its own short transaction (not `DELETE … WHERE id IN (SELECT … LIMIT n)`, docs/35 §1.6б). A repeated or parallel
 * run deletes nothing twice. The same command removes the orphaned pictures of `broadcasts/` ({@see pruneOrphanImages()}).
 */
#[Scoped]
final class BroadcastPruner
{
    public const ORPHAN_AGE_HOURS = 24;

    private const ORPHAN_CHUNK = 500;

    public function __construct(private readonly BroadcastReport $report) {}

    /** @return array{broadcasts: int, deliveries: int} */
    public function prune(?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $edge = $now->subDays(max(1, (int) config('broadcasts.retention_days', 180)))->format('Y-m-d H:i:s');
        $chunk = max(100, (int) config('broadcasts.prune_chunk', 5000));
        $out = ['broadcasts' => 0, 'deliveries' => 0];

        $broadcasts = Broadcast::query()
            ->whereIn('status', [BroadcastStatus::Sent, BroadcastStatus::Cancelled])
            ->where('finished_at', '<', $edge)
            ->orderBy('id')
            ->get();

        foreach ($broadcasts as $broadcast) {
            if ($broadcast->totals === null) {
                // The numbers of the page outlive the rows. Written before the first delete; a crash in between leaves both.
                $totals = $this->report->totals($broadcast, $now);
                DB::table('broadcasts')->where('id', $broadcast->id)->whereNull('totals')->update(['totals' => json_encode($totals, JSON_THROW_ON_ERROR)]);
            }

            $deleted = 0;
            do {
                $ids = DB::table('broadcast_deliveries')->where('broadcast_id', $broadcast->id)->limit($chunk)->pluck('id')->all();
                if ($ids === []) {
                    break;
                }

                $deleted += DB::table('broadcast_deliveries')->whereIn('id', $ids)->delete();
            } while (count($ids) === $chunk);

            if ($deleted > 0) {
                $out['broadcasts']++;
                $out['deliveries'] += $deleted;
            }
        }

        return $out;
    }

    /**
     * The pictures of `broadcasts/` on the private disk that no broadcast refers to and that are older than {@see ORPHAN_AGE_HOURS}
     * (an upload of a form that was refused or abandoned). Returns the files deleted.
     */
    public function pruneOrphanImages(?CarbonImmutable $now = null): int
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $disk = Storage::disk(BroadcastDeliverySender::imageDisk());
        $edge = $now->subHours(self::ORPHAN_AGE_HOURS)->getTimestamp();
        $deleted = 0;

        $old = array_values(array_filter(
            $disk->files(BroadcastDeliverySender::imageDirectory()),
            static fn (string $path): bool => $disk->lastModified($path) < $edge,
        ));

        foreach (array_chunk($old, self::ORPHAN_CHUNK) as $paths) {
            $used = DB::table('broadcasts')->whereIn('image_path', $paths)->pluck('image_path')->all();
            foreach (array_diff($paths, $used) as $path) {
                if ($disk->delete($path)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
