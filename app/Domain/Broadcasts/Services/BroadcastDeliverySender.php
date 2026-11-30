<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\DTO\BroadcastBatchOutcome;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Enums\SourceState;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Polls\Services\PollAudienceQuery;
use App\Domain\Polls\Services\PollDeliverySender;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\DTO\PhotoSource;
use App\Domain\Telegram\DTO\SentMessage;
use App\Domain\Telegram\Exceptions\TelegramApiException;
use App\Domain\Telegram\Exceptions\TelegramForbiddenException;
use App\Domain\Telegram\Exceptions\TelegramRateLimitedException;
use App\Domain\Telegram\Services\DmReachability;
use App\Domain\Telegram\Services\GroupBotRemoval;
use App\Domain\Telegram\Services\TelegramMessageRateLimiter;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The broadcast of a launched announcement (docs/41 §4.4): the body of {@see SendBroadcastBatchJob}, the twin of
 * {@see PollDeliverySender}. At most ONE message per delivery, whatever crashes, retries or parallel workers do.
 *
 * One batch:
 *  1. **Lease** (1 statement): up to `broadcasts.batch_size` rows that are `pending` and not leased by a live worker, in id order
 *     along `broadcast_deliveries_unsent_idx`, `FOR UPDATE SKIP LOCKED` (PostgreSQL), stamped `claimed_at`.
 *  2. Per row: a slot of the bulk budget ({@see TelegramMessageRateLimiter::reserveGlobalBelow()} under `broadcasts.send_per_second`
 *     - shared with the poll broadcasts, none while any other sender is refused), then **the step to `sending`** (1 statement):
 *     `status = 'pending'` AND the broadcast is still `sending` AND the learner is still reachable / the group still eligible. This
 *     conditional UPDATE is what makes the send unique. Then the Telegram call, then the **result** (1 statement).
 *  3. A 429 in a private chat (the bot's budget): the row goes back to `pending`, the rest of the lease is released, the job comes back
 *     after `retry_after`. A 429 in a GROUP (the chat's own 20/min): the row is parked - its lease is set to run out at `retry_after`
 *     so no chain takes it before - and the batch goes on with the next row ({@see park()}). A transport error: the row is `unknown`,
 *     the lease released, the exception thrown. No slot / budget spent: the lease is released, a fresh job goes on.
 *  4. Nothing left to lease: `sending → sent` when no non-test row is `pending` or `sending` any more (1 statement); else, if parked or
 *     leased rows are still `pending`, the chain comes back when the earliest lease runs out ({@see nextLeaseEnd()}).
 *  5. The broadcast cannot go on by itself - the picture is gone and Telegram has no `file_id`, the source post was deleted or
 *     cannot be forwarded, the source channel vanished, or Telegram refuses every message alike ({@see MAX_REPEATED_REFUSALS}) - it
 *     stops for good ({@see BroadcastLauncher::halt()}), reported once.
 *
 * A refusal of `forwardMessage` names no chat: a 403 "bot was kicked from the channel chat" or a 400 "chat not found" may be about the
 * recipient OR about the source. Only `bot_blocked`, `not_started` and `user_deactivated` are the recipient's beyond doubt
 * ({@see BroadcastSourceChecker::aboutRecipient()}); for every other reason the source is probed ({@see BroadcastSourceChecker::probe()},
 * the verdict kept for the batch and asked again after {@see REPROBE_AFTER} such refusals): gone → the broadcast halts and nobody is
 * marked; there → the recipient is; no answer → the row waits, the chain goes on after a short delay.
 *
 * Reports: a definite refusal of one message (`failed`) is reported once per distinct refusal and batch, at the end of the batch; the
 * refusal that tripped the fuse is reported by the halt alone.
 *
 * Statements: 2 per message + at most 5 per batch (the broadcast, the lease, the release, the finish, the next lease end) - a test pins
 * it. The status literals in the SQL are constants on purpose (never bindings): the planner proves the partial index from them.
 */
#[Scoped]
final class BroadcastDeliverySender
{
    /** The log source of a group's 403 ({@see GroupBotRemoval}). */
    public const SOURCE = 'broadcast';

    /** The source verdict `Available` of a batch is asked again after this many more refusals that might be the source's. */
    public const REPROBE_AFTER = 3;

    /** The default of `broadcasts.max_repeated_refusals` (docs/41 §4.4). */
    public const MAX_REPEATED_REFUSALS = 20;

    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly TelegramMessageRateLimiter $outbound,
        private readonly DmReachability $reachability,
        private readonly GroupBotRemoval $groupRemoval,
        private readonly BroadcastMessenger $messenger,
        private readonly BroadcastSourceChecker $source,
        private readonly BroadcastLauncher $launcher,
    ) {}

    public function sendBatch(int $broadcastId, int $budgetSeconds, ?CarbonImmutable $now = null): BroadcastBatchOutcome
    {
        $clock = static fn (): CarbonImmutable => ($now ?? CarbonImmutable::now())->utc();
        $deadline = hrtime(true) + max(0, $budgetSeconds) * 1_000_000_000;
        $maxWaitMs = max(0, (int) config('telegram.outbound.sync_wait_ms', 2000));
        $ceiling = (int) config('broadcasts.send_per_second', 15);
        $maxRepeated = max(0, (int) config('broadcasts.max_repeated_refusals', self::MAX_REPEATED_REFUSALS));
        $count = ['sent' => 0, 'skipped' => 0, 'forbidden' => 0, 'failed' => 0, 'unknown' => 0, 'released' => 0, 'parked' => 0];

        /** @var Broadcast|null $broadcast */
        $broadcast = Broadcast::query()->find($broadcastId);
        if ($broadcast === null || $broadcast->status !== BroadcastStatus::Sending || $this->pastDeadline($broadcast, $clock())) {
            return new BroadcastBatchOutcome;
        }

        if (! $broadcast->isForward() && $broadcast->image_file_id === null && ! self::pictureReadable($broadcast)) {
            return $this->halt($broadcast, BroadcastLaunchException::IMAGE_MISSING, $count);
        }

        $leasedAt = $clock()->startOfSecond();
        $rows = $this->lease($broadcastId, $leasedAt);
        if ($rows === []) {
            if ($this->finishIfDone($broadcastId, $clock())) {
                return new BroadcastBatchOutcome;
            }

            // Rows parked after a group's 429 or leased by another chain are still pending: come back when the earliest lease ends.
            $wait = $this->nextLeaseEnd($broadcastId, $clock());

            return $wait === null ? new BroadcastBatchOutcome : new BroadcastBatchOutcome(more: true, delaySeconds: $wait);
        }

        $more = true;
        $delay = 0;

        // The verdict on the source of a forward (docs/41 §2.4), kept for the batch; how many doubtful refusals it has answered.
        $sourceState = null;
        $sinceProbe = 0;

        // The fuse: the last distinct refusal and how many rows in a row got it; the distinct refusals of the batch to report at its end.
        $lastRefusal = null;
        $repeated = 0;
        $tripped = null;
        /** @var array<string, TelegramApiException> $refusals */
        $refusals = [];

        try {
            foreach ($rows as $i => $row) {
                $rest = array_slice($rows, $i);

                if ($i > 0 && hrtime(true) >= $deadline) {
                    $count['released'] += $this->release($rest, $leasedAt);

                    break;
                }

                if (! $this->outbound->awaitGlobalBelow($ceiling, $maxWaitMs)) {
                    $count['released'] += $this->release($rest, $leasedAt);
                    $delay = $this->outbound->globalRetryDelay();

                    break;
                }

                $took = $this->takeForSending($row['id'], $clock());
                if (! $took) {
                    $why = $this->whyNotTaken($row['id']);
                    if ($why === 'stopped') {
                        $more = false;

                        break;
                    }
                    if ($why === 'unreachable') {
                        $count['skipped'] += $this->finish($row['id'], 'pending', 'skipped', 'unreachable');
                    }

                    continue;
                }

                try {
                    $sent = $this->transmit($broadcast, $row['chat_id'], $row['locale']);
                } catch (BroadcastLaunchException $e) {
                    // The picture vanished while the broadcast ran: nothing was sent for this row. It and the rest are skipped.
                    $count['skipped'] += $this->finish($row['id'], 'sending', 'skipped', $e->reason);
                    $count['released'] += $this->release(array_slice($rest, 1), $leasedAt);

                    return $this->halt($broadcast, $e->reason, $count);
                } catch (TelegramForbiddenException $e) {
                    if ($broadcast->isForward() && ! BroadcastSourceChecker::aboutRecipient($e)) {
                        if ($sourceState !== SourceState::Available || $sinceProbe >= self::REPROBE_AFTER) {
                            $sourceState = $this->source->probe($broadcast);
                            $sinceProbe = 0;
                        }
                        $sinceProbe++;

                        if ($sourceState === SourceState::Unavailable) {
                            // Not the recipient: the source channel is gone (or the bot is out of it). Nobody is marked, the broadcast stops.
                            $count['skipped'] += $this->finish($row['id'], 'sending', 'skipped', BroadcastLaunchException::SOURCE_UNAVAILABLE);
                            $count['released'] += $this->release(array_slice($rest, 1), $leasedAt);

                            return $this->halt($broadcast, BroadcastLaunchException::SOURCE_UNAVAILABLE, $count);
                        }

                        if ($sourceState === SourceState::Unknown) {
                            // The check got no answer: nothing is decided. The row waits for the next job, nobody is marked, no halt.
                            $this->finish($row['id'], 'sending', 'pending', null, unlease: true);
                            $count['released'] += $this->release(array_slice($rest, 1), $leasedAt) + 1;
                            $delay = $this->outbound->globalRetryDelay();
                            Log::info('broadcasts.source_check_deferred', ['broadcast_id' => $broadcastId, 'reason' => $e->reason, 'delay' => $delay]);

                            break;
                        }
                    }

                    $this->finish($row['id'], 'sending', 'forbidden', $e->reason);
                    $this->markUnreachable($row, $e, $clock());
                    $count['forbidden']++;

                    continue;
                } catch (TelegramRateLimitedException $e) {
                    if ($row['telegram_group_id'] !== null) {
                        // The group's own flood limit, not the bot's: the client paused that chat only. The row keeps its lease until
                        // `retry_after` so no chain sends it before, and the batch goes on - the DMs' budget is free.
                        $count['parked'] += $this->park($row['id'], $clock()->addSeconds($e->retryAfter));
                        Log::info('broadcasts.group_rate_limited', ['broadcast_id' => $broadcastId, 'telegram_group_id' => $row['telegram_group_id'], 'retry_after' => $e->retryAfter]);

                        continue;
                    }

                    // Not delivered: back to `pending` for the next job, with the rest of the lease. The client has paused the bot.
                    $this->finish($row['id'], 'sending', 'pending', null, unlease: true);
                    $count['released'] += $this->release(array_slice($rest, 1), $leasedAt) + 1;
                    $delay = max($e->retryAfter, $this->outbound->globalRetryDelay());
                    Log::info('broadcasts.rate_limited', ['broadcast_id' => $broadcastId, 'retry_after' => $e->retryAfter]);

                    break;
                } catch (TelegramApiException $e) {
                    if ($e->isApiResponse()) {
                        $why = $broadcast->isForward() ? BroadcastSourceChecker::refusal($e) : null;
                        if ($why !== null) {
                            // The post was deleted or cannot be forwarded: no send can succeed from now on.
                            $count['skipped'] += $this->finish($row['id'], 'sending', 'skipped', $why);
                            $count['released'] += $this->release(array_slice($rest, 1), $leasedAt);

                            return $this->halt($broadcast, $why, $count);
                        }

                        // A definite refusal of this one message: it will not get better by a retry.
                        $this->finish($row['id'], 'sending', 'failed', 'http_'.$e->getCode());
                        $count['failed']++;

                        $key = self::refusalKey($e);
                        $refusals[$key] ??= $e;
                        $repeated = $lastRefusal === $key ? $repeated + 1 : 1;
                        $lastRefusal = $key;

                        if ($maxRepeated > 0 && $repeated >= $maxRepeated) {
                            // The same refusal for everybody: the button, the text, ... is wrong for Telegram. Stop, report once.
                            $tripped = $key;
                            $count['released'] += $this->release(array_slice($rest, 1), $leasedAt);
                            Log::warning('broadcasts.repeated_refusals', ['broadcast_id' => $broadcastId, 'count' => $repeated, 'error' => $e->getMessage()]);

                            return $this->halt($broadcast, BroadcastLaunchException::REPEATED_REFUSALS, $count, $e);
                        }

                        continue;
                    }

                    // A timeout / 5xx: it may have been delivered - never again. Stop, let the job back off; the counts go to the log.
                    $count['unknown'] += $this->finish($row['id'], 'sending', 'unknown', 'transport');
                    $count['released'] += $this->release(array_slice($rest, 1), $leasedAt);
                    Log::warning('broadcasts.transport_failed', ['broadcast_id' => $broadcastId, ...$count]);

                    throw $e;
                }

                DB::update(
                    "UPDATE broadcast_deliveries SET status = 'sent', message_id = ?, sent_at = ?, error_code = NULL WHERE id = ? AND status = 'sending'",
                    [$sent->messageId, $clock()->format('Y-m-d H:i:s'), $row['id']],
                );
                $count['sent']++;
                $lastRefusal = null;
                $repeated = 0;
                $this->rememberFileId($broadcast, $sent);
            }
        } finally {
            foreach ($refusals as $key => $refused) {
                if ($key !== $tripped) {
                    report($refused);
                }
            }
        }

        return new BroadcastBatchOutcome(...$count, more: $more, delaySeconds: $delay);
    }

    /**
     * Sends the message of a delivery: the forward of the source post, or the text / the photo (by `file_id` once Telegram knows
     * it, else the file of the private disk; a refusal of the stored `file_id` itself is retried once by an upload).
     *
     * @throws TelegramForbiddenException the recipient cannot be reached (for a forward: or the source cannot be seen)
     * @throws TelegramApiException any other refusal ({@see TelegramRateLimitedException} for a 429), a timeout
     * @throws BroadcastLaunchException {@see BroadcastLaunchException::IMAGE_MISSING}: an upload is needed and the file cannot be
     *                                  read; {@see BroadcastLaunchException::SOURCE_INVALID}: a forward without a source (nothing was sent)
     */
    public function transmit(Broadcast $broadcast, int|string $chatId, string $locale): SentMessage
    {
        if ($broadcast->isForward()) {
            $source = BroadcastSourceChecker::source($broadcast);
            $messageId = $broadcast->source_message_id;
            if ($source === null || $messageId === null || $messageId <= 0) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::SOURCE_INVALID);
            }

            return $this->telegram->forwardMessage($chatId, $source, $messageId);
        }

        $text = $this->messenger->text($broadcast, $locale);
        $keyboard = $this->messenger->keyboard($broadcast, $locale, $chatId);

        if (! $broadcast->hasPicture()) {
            return $this->telegram->sendTextMessage($chatId, $text, $keyboard);
        }

        if ($broadcast->image_file_id !== null) {
            try {
                return $this->telegram->sendPhotoMessage($chatId, PhotoSource::fileId($broadcast->image_file_id), $text, $keyboard);
            } catch (TelegramForbiddenException|TelegramRateLimitedException $e) {
                throw $e;
            } catch (TelegramApiException $e) {
                if (! $e->isApiResponse() || $broadcast->image_path === null || ! PollDeliverySender::refusesFileId($e)) {
                    throw $e;
                }

                Log::warning('broadcasts.file_id_refused', ['broadcast_id' => $broadcast->id, 'error' => $e->getMessage()]);
                DB::table('broadcasts')->where('id', $broadcast->id)->where('image_file_id', $broadcast->image_file_id)->update(['image_file_id' => null]);
                $broadcast->image_file_id = null;
            }
        }

        if (! self::pictureReadable($broadcast)) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::IMAGE_MISSING);
        }

        return $this->telegram->sendPhotoMessage($chatId, PhotoSource::file(Storage::disk(self::imageDisk())->path((string) $broadcast->image_path)), $text, $keyboard);
    }

    /** The private disk of the pictures (`local`, under `broadcasts/`). */
    public static function imageDisk(): string
    {
        return 'local';
    }

    public static function imageDirectory(): string
    {
        return 'broadcasts';
    }

    /** Whether the picture can be uploaded: no picture, or its file on the private disk is there and readable. */
    public static function pictureReadable(Broadcast $broadcast): bool
    {
        if ($broadcast->image_path === null || $broadcast->image_path === '') {
            return true;
        }

        $disk = Storage::disk(self::imageDisk());
        if (! $disk->exists($broadcast->image_path)) {
            return false;
        }

        $path = $disk->path($broadcast->image_path);

        return is_file($path) && is_readable($path);
    }

    /** The first photo that went out by upload gives the `file_id` every later send uses. */
    public function rememberFileId(Broadcast $broadcast, SentMessage $sent): void
    {
        if ($broadcast->image_file_id !== null || $broadcast->image_path === null || $sent->photoFileId === null) {
            return;
        }

        DB::table('broadcasts')->where('id', $broadcast->id)->whereNull('image_file_id')->update(['image_file_id' => $sent->photoFileId]);
        $broadcast->image_file_id = $sent->photoFileId;
    }

    /** `sending → sent` once no non-test row is `pending` or `sending` and the insert has finished. One statement along the partial index. */
    public function finishIfDone(int $broadcastId, ?CarbonImmutable $now = null): bool
    {
        $stamp = ($now ?? CarbonImmutable::now())->utc()->format('Y-m-d H:i:s');

        return DB::update(
            "UPDATE broadcasts SET status = 'sent', finished_at = ?, updated_at = ? WHERE id = ? AND status = 'sending' AND recipient_count IS NOT NULL "
            ."AND NOT EXISTS (SELECT 1 FROM broadcast_deliveries d WHERE d.broadcast_id = broadcasts.id AND d.status IN ('pending', 'sending') "
            .'AND d.is_test = false)',
            [$stamp, $stamp, $broadcastId],
        ) > 0;
    }

    /** The fingerprint of a definite refusal: the code and the wording, so "the same refusal again" can be told. */
    public static function refusalKey(TelegramApiException $e): string
    {
        return $e->getCode().':'.strtolower(trim($e->getMessage()));
    }

    /**
     * @return list<array{id: int, chat_id: int, learner_id: int|null, telegram_group_id: int|null, locale: string}> in id order
     */
    private function lease(int $broadcastId, CarbonImmutable $at): array
    {
        $lock = DB::getDriverName() === 'pgsql' ? ' FOR UPDATE SKIP LOCKED' : '';
        $stamp = $at->format('Y-m-d H:i:s');

        $rows = DB::select(
            'WITH c AS (SELECT id FROM broadcast_deliveries WHERE broadcast_id = ? AND status = \'pending\' '
            .'AND (claimed_at IS NULL OR claimed_at < ?) ORDER BY id LIMIT ?'.$lock.') '
            .'UPDATE broadcast_deliveries SET claimed_at = ? WHERE id IN (SELECT id FROM c) '
            .'RETURNING id, chat_id, learner_id, telegram_group_id, locale',
            [$broadcastId, $at->subSeconds(self::leaseSeconds())->format('Y-m-d H:i:s'), max(1, (int) config('broadcasts.batch_size', 100)), $stamp],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row->id,
                'chat_id' => (int) $row->chat_id,
                'learner_id' => $row->learner_id === null ? null : (int) $row->learner_id,
                'telegram_group_id' => $row->telegram_group_id === null ? null : (int) $row->telegram_group_id,
                'locale' => (string) $row->locale,
            ];
        }
        usort($out, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        return $out;
    }

    /**
     * Seconds until the earliest lease of a `pending` row of the broadcast runs out (a row parked after a group's 429, or one leased by
     * another chain), at least 1 and at most `lease_seconds`; null when no row is `pending`. One statement along the partial index.
     */
    private function nextLeaseEnd(int $broadcastId, CarbonImmutable $now): ?int
    {
        $row = DB::selectOne(
            "SELECT count(*) AS n, min(claimed_at) AS earliest FROM broadcast_deliveries WHERE broadcast_id = ? AND status = 'pending'",
            [$broadcastId],
        );

        if ($row === null || (int) $row->n === 0) {
            return null;
        }

        if (! is_string($row->earliest) || $row->earliest === '') {
            return $this->outbound->globalRetryDelay();
        }

        $ends = CarbonImmutable::parse($row->earliest, 'UTC')->addSeconds(self::leaseSeconds());

        return min(self::leaseSeconds(), max(1, $ends->getTimestamp() - $now->getTimestamp() + 1));
    }

    /**
     * The step `pending → sending`: only while the broadcast is `sending` and the recipient can still be written to - the learner by
     * the same definition as the audience ({@see PollAudienceQuery::reachableSql()}), the group by the same as the insert
     * ({@see BroadcastGroupQuery::eligibleSql()}).
     */
    private function takeForSending(int $deliveryId, CarbonImmutable $at): bool
    {
        return DB::update(
            "UPDATE broadcast_deliveries SET status = 'sending', claimed_at = ? WHERE id = ? AND status = 'pending' "
            ."AND EXISTS (SELECT 1 FROM broadcasts b WHERE b.id = broadcast_deliveries.broadcast_id AND b.status = 'sending') "
            .'AND ((broadcast_deliveries.learner_id IS NOT NULL AND EXISTS (SELECT 1 FROM learners l WHERE l.id = broadcast_deliveries.learner_id AND '.PollAudienceQuery::reachableSql('l').')) '
            .'OR (broadcast_deliveries.telegram_group_id IS NOT NULL AND EXISTS (SELECT 1 FROM telegram_groups g WHERE g.id = broadcast_deliveries.telegram_group_id AND '.BroadcastGroupQuery::eligibleSql('g').')))',
            [$at->format('Y-m-d H:i:s'), $deliveryId],
        ) === 1;
    }

    /** @return 'stopped'|'unreachable'|'taken' */
    private function whyNotTaken(int $deliveryId): string
    {
        $row = DB::selectOne(
            'SELECT d.status AS delivery, b.status AS broadcast FROM broadcast_deliveries d JOIN broadcasts b ON b.id = d.broadcast_id WHERE d.id = ?',
            [$deliveryId],
        );

        if ($row === null) {
            return 'taken'; // the learner / group was purged meanwhile: the row went with them
        }

        if ($row->broadcast !== BroadcastStatus::Sending->value) {
            return 'stopped';
        }

        return $row->delivery === 'pending' ? 'unreachable' : 'taken';
    }

    private function finish(int $deliveryId, string $from, string $to, ?string $errorCode, bool $unlease = false): int
    {
        return DB::update(
            'UPDATE broadcast_deliveries SET status = ?, error_code = ?'.($unlease ? ', claimed_at = NULL' : '').' WHERE id = ? AND status = ?',
            [$to, $errorCode, $deliveryId, $from],
        );
    }

    /**
     * A row refused by the GROUP's flood limit goes back to `pending` with a lease that runs out at `$until`: `claimed_at` is set to
     * `$until - lease_seconds`, which is exactly what {@see lease()} compares against, so no chain takes the row before `$until`, the
     * release of this batch ({@see release()} matches `claimed_at` of the lease) leaves it alone, and the sweep counts it as a live lease.
     */
    private function park(int $deliveryId, CarbonImmutable $until): int
    {
        return DB::update(
            "UPDATE broadcast_deliveries SET status = 'pending', error_code = NULL, claimed_at = ? WHERE id = ? AND status = 'sending'",
            [$until->subSeconds(self::leaseSeconds())->format('Y-m-d H:i:s'), $deliveryId],
        );
    }

    /** @param list<array{id: int, chat_id: int, learner_id: int|null, telegram_group_id: int|null, locale: string}> $rows */
    private function release(array $rows, CarbonImmutable $leasedAt): int
    {
        if ($rows === []) {
            return 0;
        }

        return DB::table('broadcast_deliveries')
            ->whereIn('id', array_column($rows, 'id'))
            ->whereRaw("status = 'pending'")
            ->where('claimed_at', $leasedAt->format('Y-m-d H:i:s'))
            ->update(['claimed_at' => null]);
    }

    /**
     * The recipient refused the bot: a learner's DM is closed ({@see DmReachability}), a group lost the bot ({@see GroupBotRemoval}).
     *
     * @param  array{id: int, chat_id: int, learner_id: int|null, telegram_group_id: int|null, locale: string}  $row
     */
    private function markUnreachable(array $row, TelegramForbiddenException $e, CarbonImmutable $at): void
    {
        if ($row['telegram_group_id'] !== null) {
            $this->groupRemoval->disable($row['telegram_group_id'], $e, self::SOURCE);

            return;
        }

        $this->reachability->markUnreachable($row['chat_id'], $e->reason, $at);
    }

    private function pastDeadline(Broadcast $broadcast, CarbonImmutable $now): bool
    {
        return $broadcast->launched_at !== null
            && $now->greaterThanOrEqualTo(SendBroadcastBatchJob::deadline(CarbonImmutable::instance($broadcast->launched_at)));
    }

    private static function leaseSeconds(): int
    {
        return max(1, (int) config('broadcasts.lease_seconds', 300));
    }

    /**
     * The broadcast cannot go on (the picture or the source is gone, Telegram refuses everything alike): `cancelled`, the pending rows
     * `skipped` with `$reason`, reported once by the batch that stopped it (with the refusal as the cause when there is one), the chain ends.
     *
     * @param  array{sent: int, skipped: int, forbidden: int, failed: int, unknown: int, released: int, parked: int}  $count
     */
    private function halt(Broadcast $broadcast, string $reason, array $count, ?TelegramApiException $cause = null): BroadcastBatchOutcome
    {
        if ($this->launcher->halt($broadcast->id, $reason)) {
            report(new RuntimeException("The broadcast {$broadcast->id} stopped: {$reason}.", 0, $cause));
        }

        return new BroadcastBatchOutcome(...$count, more: false);
    }
}
