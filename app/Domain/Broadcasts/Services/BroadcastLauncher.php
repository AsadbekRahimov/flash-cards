<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Support\BroadcastButton;
use App\Domain\Localization\Services\LocaleResolver;
use App\Domain\Polls\Services\PollAudienceQuery;
use App\Domain\Polls\Services\PollLauncher;
use App\Domain\Polls\Support\PollAudience;
use App\Domain\Telegram\Services\PollMessenger;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\AuditLog;
use App\Models\Broadcast;
use App\Models\TelegramGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The life of an announcement after the form (docs/41 §4.2): launch and stop - the transitions of a poll ({@see PollLauncher})
 * without the close. Every transition is one short transaction under `broadcasts FOR UPDATE` and idempotent (a second click finds
 * the new status and returns false).
 *
 * Launch:
 *  1. under the lock `draft → sending`, `launched_at`, the normalized audience written back, `recipient_count = NULL`; the
 *     broadcast must be deliverable ({@see assertLaunchable()}) and a test send of the CURRENT content must have reached an
 *     administrator (the test deliveries go with every change of the content, {@see BroadcastEditor}; a forward also needs the
 *     channel id the test send stored);
 *  2. the recipients by ranges of ids ({@see fill()}): the learners of the audience ({@see PollAudienceQuery}, the same definition
 *     as the preview count, `created_at ≤ launched_at`), then the groups with the bot ({@see BroadcastGroupQuery}) in the group's
 *     language ({@see LocaleResolver::forGroup()}); each range its own short transaction under `broadcasts FOR SHARE`, `ON CONFLICT
 *     DO NOTHING` on the unique key of the kind - a stop waits for the range in flight, the next range sees it;
 *  3. `recipient_count` (the insert is complete) and `broadcasts.workers` job chains start.
 * If the process dies inside step 2 the broadcast stays `sending` with `recipient_count` NULL: `broadcasts:sweep` runs {@see fill()}
 * again (idempotent) and starts the chains.
 *
 * Stop ({@see cancel()}): `draft|sending → cancelled`, `finished_at`, the rows still `pending` → `skipped` (`cancelled`) in chunks.
 * {@see halt()} is the stop from inside the broadcast (the picture or the source post vanished): no user, the reason in the audit.
 */
#[Scoped]
final class BroadcastLauncher
{
    public const AUDIT_LAUNCHED = 'broadcast.launched';

    public const AUDIT_CANCELLED = 'broadcast.cancelled';

    private const SKIP_CHUNK = 5000;

    public function __construct(
        private readonly PollAudienceQuery $audience,
        private readonly BroadcastGroupQuery $groups,
        private readonly BroadcastMessenger $messenger,
        private readonly LocaleResolver $locales,
    ) {}

    /**
     * @return bool true = this call launched it; false = it was not a draft any more
     *
     * @throws BroadcastLaunchException when the broadcast cannot go out as it is (nothing is written)
     */
    public function launch(Broadcast $broadcast, User $by, ?CarbonImmutable $now = null): bool
    {
        $now = ($now ?? CarbonImmutable::now())->utc()->startOfSecond();

        $launched = DB::transaction(function () use ($broadcast, $by, $now): ?Broadcast {
            /** @var Broadcast|null $locked */
            $locked = Broadcast::query()->whereKey($broadcast->id)->lockForUpdate()->first();
            if ($locked === null || $locked->status !== BroadcastStatus::Draft) {
                return null;
            }

            $this->assertLaunchable($locked);

            $locked->forceFill([
                'status' => BroadcastStatus::Sending,
                'launched_at' => $now,
                'launched_by_user_id' => $by->id,
                'audience' => PollAudience::from($locked->audience)->toArray(),
                'recipient_count' => null,
            ])->save();

            AuditLog::query()->create([
                'user_id' => $by->id,
                'action' => self::AUDIT_LAUNCHED,
                'entity_type' => Broadcast::class,
                'entity_id' => $locked->id,
                'meta' => [
                    'kind' => $locked->kind->value,
                    'to_learners' => $locked->to_learners,
                    'to_groups' => $locked->to_groups,
                    'audience' => $locked->audience,
                ],
            ]);

            return $locked;
        });

        if ($launched === null) {
            return false;
        }

        $this->fill($launched);
        $broadcast->refresh();

        return true;
    }

    /**
     * Steps 2-3 of the launch, also the resume of `broadcasts:sweep`. Stops quietly when the broadcast is no longer `sending`.
     *
     * @return int|null the recipients inserted, null when it was stopped meanwhile
     */
    public function fill(Broadcast $broadcast): ?int
    {
        $launchedAt = $broadcast->launched_at === null ? CarbonImmutable::now()->utc() : CarbonImmutable::instance($broadcast->launched_at)->utc();
        $chunk = max(100, (int) config('broadcasts.insert_chunk', 2000));

        if ($broadcast->to_learners) {
            $audience = PollAudience::from($broadcast->audience);
            $open = $this->fillByRanges('learners', $chunk, $broadcast->id, fn (int $from, int $to): int => $this->insertLearners($broadcast->id, $audience, $launchedAt, $from, $to));
            if (! $open) {
                return null;
            }
        }

        if ($broadcast->to_groups) {
            $open = $this->fillByRanges('telegram_groups', $chunk, $broadcast->id, fn (int $from, int $to): int => $this->insertGroups($broadcast->id, $from, $to));
            if (! $open) {
                return null;
            }
        }

        $count = DB::table('broadcast_deliveries')->where('broadcast_id', $broadcast->id)->where('is_test', false)->count();
        $marked = DB::table('broadcasts')
            ->where('id', $broadcast->id)
            ->where('status', BroadcastStatus::Sending->value)
            ->whereNull('recipient_count')
            ->update(['recipient_count' => $count, 'updated_at' => now()]);

        if ($marked === 0) {
            return null;
        }

        $this->startWorkers($broadcast->id, $launchedAt);

        return $count;
    }

    /**
     * Starts the job chains (the launch, a resumed insert, a sweep of a stalled broadcast): one job per slot 0..workers-1, skipping
     * a slot whose job is still waiting in the queue ({@see SendBroadcastBatchJob::enqueue()}). Returns the jobs queued.
     */
    public function startWorkers(int $broadcastId, CarbonImmutable $launchedAt, int $workers = 0): int
    {
        $notAfter = SendBroadcastBatchJob::deadline($launchedAt)->getTimestamp();
        $workers = $workers > 0 ? $workers : max(1, (int) config('broadcasts.workers', 2));
        $queued = 0;

        for ($slot = 0; $slot < $workers; $slot++) {
            if (SendBroadcastBatchJob::enqueue($broadcastId, $notAfter, $slot)) {
                $queued++;
            }
        }

        return $queued;
    }

    /**
     * Stops the broadcast: `draft` or `sending` → `cancelled`; the rows not sent yet become `skipped`.
     *
     * @return bool true = this call stopped it
     */
    public function cancel(Broadcast $broadcast, User $by, ?CarbonImmutable $now = null): bool
    {
        $done = $this->transition($broadcast->id, [BroadcastStatus::Draft, BroadcastStatus::Sending], BroadcastStatus::Cancelled, $by, [], $now);

        if ($done) {
            $this->skipPending($broadcast->id, 'cancelled');
            $broadcast->refresh();
        }

        return $done;
    }

    /**
     * The stop from inside the broadcast (the picture is gone, the source post was deleted, the channel vanished -
     * {@see BroadcastDeliverySender}): `sending → cancelled` with no user (audit `broadcast.cancelled`, `reason` in the meta), the
     * rows still `pending` → `skipped` with `$reason`. True = this call stopped it: the caller reports the cause once.
     */
    public function halt(int $broadcastId, string $reason, ?CarbonImmutable $now = null): bool
    {
        $done = $this->transition($broadcastId, [BroadcastStatus::Sending], BroadcastStatus::Cancelled, null, ['reason' => $reason], $now);
        $this->skipPending($broadcastId, $reason);

        return $done;
    }

    /** The rows still `pending` → `skipped` with `$reason`, in chunks along the partial index; `sending` rows are left to their worker. */
    public function skipPending(int $broadcastId, string $reason): int
    {
        $total = 0;

        do {
            $ids = DB::table('broadcast_deliveries')
                ->where('broadcast_id', $broadcastId)
                ->whereRaw("status = 'pending'")
                ->limit(self::SKIP_CHUNK)
                ->pluck('id')
                ->all();

            if ($ids === []) {
                break;
            }

            $total += DB::table('broadcast_deliveries')
                ->whereIn('id', $ids)
                ->whereRaw("status = 'pending'")
                ->update(['status' => BroadcastDeliveryStatus::Skipped->value, 'error_code' => $reason, 'claimed_at' => null]);
        } while (count($ids) === self::SKIP_CHUNK);

        return $total;
    }

    /**
     * @param  list<BroadcastStatus>  $from
     * @param  array<string, string>  $meta
     */
    private function transition(int $broadcastId, array $from, BroadcastStatus $to, ?User $by, array $meta, ?CarbonImmutable $now): bool
    {
        $now = ($now ?? CarbonImmutable::now())->utc();

        return DB::transaction(function () use ($broadcastId, $from, $to, $by, $meta, $now): bool {
            /** @var Broadcast|null $locked */
            $locked = Broadcast::query()->whereKey($broadcastId)->lockForUpdate()->first();
            if ($locked === null || ! in_array($locked->status, $from, true)) {
                return false;
            }

            $was = $locked->status;
            $locked->forceFill(['status' => $to, 'finished_at' => $now])->save();

            AuditLog::query()->create([
                'user_id' => $by?->id,
                'action' => self::AUDIT_CANCELLED,
                'entity_type' => Broadcast::class,
                'entity_id' => $locked->id,
                'meta' => ['from' => $was->value, ...$meta],
            ]);

            return true;
        });
    }

    /** @throws BroadcastLaunchException */
    private function assertLaunchable(Broadcast $broadcast): void
    {
        if (! $broadcast->to_learners && ! $broadcast->to_groups) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::NO_RECIPIENTS);
        }

        if ($broadcast->isForward()) {
            if (BroadcastSourceChecker::link($broadcast) === null) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::SOURCE_INVALID);
            }
            if ($broadcast->button !== null && BroadcastButton::from($broadcast->button) !== null) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::BUTTON_FORBIDDEN);
            }
        } else {
            if (! $this->messenger->fits($broadcast)) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::TOO_LONG);
            }
            try {
                BroadcastButton::from($broadcast->button);
            } catch (InvalidArgumentException) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::BUTTON_INVALID);
            }
            // The file is needed whenever Telegram refuses the stored `file_id` (the broadcast uploads it again).
            if (! BroadcastDeliverySender::pictureReadable($broadcast)) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::IMAGE_MISSING);
            }
        }

        // A forward is tested when the source was verified too: the test send stores the channel's numeric id, a change of the link
        // drops it (BroadcastEditor), so a missing id means no test send saw THIS channel.
        if ($broadcast->isForward() && ($broadcast->source_chat_id === null || $broadcast->source_chat_id === 0)) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::UNTESTED);
        }

        // The test deliveries of a draft go whenever its content changes (BroadcastEditor): one that is still here reached with THIS content.
        $tested = DB::table('broadcast_deliveries')
            ->where('broadcast_id', $broadcast->id)
            ->where('is_test', true)
            ->where('status', BroadcastDeliveryStatus::Sent->value)
            ->exists();

        if (! $tested) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::UNTESTED);
        }
    }

    /**
     * Runs `$insert` over the ids of `$table` by ranges of `$chunk`, each range its own transaction under `broadcasts FOR SHARE`.
     *
     * @param  'learners'|'telegram_groups'  $table
     * @param  callable(int, int): int  $insert
     * @return bool false when the broadcast stopped meanwhile
     */
    private function fillByRanges(string $table, int $chunk, int $broadcastId, callable $insert): bool
    {
        $bounds = DB::table($table)->selectRaw('min(id) as lo, max(id) as hi')->first();
        $lo = (int) ($bounds->lo ?? 0);
        $hi = (int) ($bounds->hi ?? 0);

        for ($from = $lo; $hi > 0 && $from <= $hi; $from += $chunk) {
            $to = min($hi, $from + $chunk - 1);

            $open = DB::transaction(function () use ($broadcastId, $insert, $from, $to): bool {
                $status = DB::table('broadcasts')->where('id', $broadcastId)->sharedLock()->value('status');
                if ($status !== BroadcastStatus::Sending->value) {
                    return false;
                }

                $insert($from, $to);

                return true;
            });

            if (! $open) {
                return false;
            }
        }

        return true;
    }

    /** One range of learner ids: one SELECT of the audience, one INSERT of its rows. Returns the rows selected. */
    private function insertLearners(int $broadcastId, PollAudience $audience, CarbonImmutable $launchedAt, int $from, int $to): int
    {
        $learners = $this->audience->for($audience, $launchedAt, $from, $to)
            ->where('learners.created_at', '<=', $launchedAt)
            ->orderBy('learners.id')
            ->toBase()
            ->get(['learners.id', 'learners.telegram_user_id', 'learners.interface_locale']);

        if ($learners->isEmpty()) {
            return 0;
        }

        $placeholders = [];
        $bindings = [];
        foreach ($learners as $learner) {
            $placeholders[] = '(?, ?, ?, ?, ?, ?)';
            array_push(
                $bindings,
                $broadcastId,
                (int) $learner->id,
                (int) $learner->telegram_user_id,
                false,
                PollMessenger::locale(is_string($learner->interface_locale) ? $learner->interface_locale : null),
                BroadcastDeliveryStatus::Pending->value,
            );
        }

        DB::insert(
            'INSERT INTO broadcast_deliveries (broadcast_id, learner_id, chat_id, is_test, locale, status) VALUES '
            .implode(', ', $placeholders).' ON CONFLICT (broadcast_id, learner_id) DO NOTHING',
            $bindings,
        );

        return $learners->count();
    }

    /** One range of group ids: one SELECT of the eligible groups (the language is in `meta`), one INSERT. */
    private function insertGroups(int $broadcastId, int $from, int $to): int
    {
        /** @var Collection<int, TelegramGroup> $groups */
        $groups = $this->groups->for($from, $to)->orderBy('telegram_groups.id')->get(['telegram_groups.id', 'telegram_groups.chat_id', 'telegram_groups.meta']);

        if ($groups->isEmpty()) {
            return 0;
        }

        $placeholders = [];
        $bindings = [];
        foreach ($groups as $group) {
            $placeholders[] = '(?, ?, ?, ?, ?, ?)';
            array_push(
                $bindings,
                $broadcastId,
                $group->id,
                $group->chat_id,
                false,
                PollMessenger::locale($this->locales->forGroup($group)),
                BroadcastDeliveryStatus::Pending->value,
            );
        }

        DB::insert(
            'INSERT INTO broadcast_deliveries (broadcast_id, telegram_group_id, chat_id, is_test, locale, status) VALUES '
            .implode(', ', $placeholders).' ON CONFLICT (broadcast_id, telegram_group_id) DO NOTHING',
            $bindings,
        );

        return $groups->count();
    }
}
