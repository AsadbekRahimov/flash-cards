<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * The status page of an announcement (docs/41 §2.6): the deliveries by kind of recipient (the learners' private chats, the groups)
 * and by status, in ONE `GROUP BY` along `(broadcast_id, learner_id)`. Test sends are not counted. Once `broadcasts:prune` has
 * deleted the rows, the snapshot it wrote into `broadcasts.totals` is returned instead.
 */
#[Scoped]
final class BroadcastReport
{
    /**
     * @return array{at: string, learners: array{recipients: int, statuses: array<string, int>}, groups: array{recipients: int, statuses: array<string, int>}}
     */
    public function totals(Broadcast $broadcast, ?CarbonImmutable $now = null): array
    {
        if (is_array($broadcast->totals) && isset($broadcast->totals['learners'], $broadcast->totals['groups'])) {
            /** @var array{at: string, learners: array{recipients: int, statuses: array<string, int>}, groups: array{recipients: int, statuses: array<string, int>}} */
            return $broadcast->totals;
        }

        $empty = array_fill_keys(array_map(static fn (BroadcastDeliveryStatus $s): string => $s->value, BroadcastDeliveryStatus::cases()), 0);
        $out = [
            'at' => ($now ?? CarbonImmutable::now())->utc()->toIso8601String(),
            'learners' => ['recipients' => 0, 'statuses' => $empty],
            'groups' => ['recipients' => 0, 'statuses' => $empty],
        ];

        $rows = DB::table('broadcast_deliveries')
            ->where('broadcast_id', $broadcast->id)
            ->where('is_test', false)
            ->groupBy('kind', 'status')
            ->selectRaw('CASE WHEN learner_id IS NOT NULL THEN 1 ELSE 0 END AS kind, status, count(*) AS n')
            ->get();

        foreach ($rows as $row) {
            $key = (int) $row->kind === 1 ? 'learners' : 'groups';
            $out[$key]['statuses'][(string) $row->status] = (int) $row->n;
            $out[$key]['recipients'] += (int) $row->n;
        }

        return $out;
    }
}
