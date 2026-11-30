<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\SourceState;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Support\PostLink;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\DTO\ChatInfo;
use App\Domain\Telegram\Exceptions\TelegramApiException;
use App\Domain\Telegram\Exceptions\TelegramForbiddenException;
use App\Domain\Telegram\Exceptions\TelegramRateLimitedException;
use App\Domain\Telegram\Services\ChatMemberStatusCache;
use App\Models\Broadcast;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The source of a forwarded announcement (docs/41 §2.4): the channel post behind `t.me/<channel>/<id>`.
 *
 *  - {@see verify()} - before the test send (so before any launch): the link parses, `getChat` sees the channel and it IS a
 *    channel, the bot is its administrator (`getChatMember` of the bot itself; the owner's requirement). The numeric id Telegram
 *    answered is stored in `source_chat_id`: from then on the forward goes by it, a renamed channel does not break the broadcast.
 *  - {@see probe()} - during the broadcast, on a refusal of `forwardMessage` that is not beyond doubt the recipient's
 *    ({@see aboutRecipient()}: a 403 of any wording other than blocked / not started / deactivated, a 400 "chat not found"): `getChat`
 *    and the bot's own `getChatMember` tell whether the source is still there. Gone → the broadcast halts, the recipient is NOT
 *    marked; there → the refusal is the recipient's; no answer → nothing is decided ({@see SourceState}).
 *  - {@see refusal()} - the 400s of `forwardMessage` that are about the SOURCE and so stop the whole broadcast.
 */
#[Scoped]
final class BroadcastSourceChecker
{
    private const ADMIN_STATUSES = ['administrator', 'creator'];

    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly ChatMemberStatusCache $members,
    ) {}

    /**
     * @throws BroadcastLaunchException `source_invalid`, `source_unavailable`, `source_not_channel`, `not_channel_admin`
     */
    public function verify(Broadcast $broadcast): ChatInfo
    {
        $link = self::link($broadcast);
        if ($link === null) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::SOURCE_INVALID);
        }

        try {
            $chat = $this->telegram->getChat($link->chat);
        } catch (TelegramApiException $e) {
            Log::info('broadcasts.source_unavailable', ['broadcast_id' => $broadcast->id, 'error' => $e->getMessage()]);

            throw BroadcastLaunchException::because(BroadcastLaunchException::SOURCE_UNAVAILABLE);
        }

        if (! $chat->isChannel()) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::SOURCE_NOT_CHANNEL);
        }

        $botId = $this->members->botId();
        if ($botId === null) {
            // A token without the numeric id (never in production): the forward itself will say whether the bot may read the channel.
            Log::warning('broadcasts.bot_id_unknown', ['broadcast_id' => $broadcast->id]);
        } else {
            try {
                $status = $this->telegram->getChatMember($chat->id, $botId)->status;
            } catch (TelegramApiException $e) {
                Log::info('broadcasts.source_admin_check_failed', ['broadcast_id' => $broadcast->id, 'error' => $e->getMessage()]);

                throw BroadcastLaunchException::because(BroadcastLaunchException::NOT_CHANNEL_ADMIN);
            }

            if (! in_array($status, self::ADMIN_STATUSES, true)) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::NOT_CHANNEL_ADMIN);
            }
        }

        if ($broadcast->source_chat_id !== $chat->id) {
            DB::table('broadcasts')->where('id', $broadcast->id)->update(['source_chat_id' => $chat->id]);
            $broadcast->source_chat_id = $chat->id;
        }

        return $chat;
    }

    /**
     * Whether the source channel is still there for the bot, asked during the broadcast when `forwardMessage` was refused with a
     * reason that may be the source's as well as the recipient's (docs/41 §2.4): `getChat` (it exists and is a channel) AND
     * `getChatMember` of the bot (`administrator` / `creator` - a public channel answers `getChat` to a bot that was kicked out of it).
     *
     * Three answers, never a guess: `Unavailable` only on a definite answer of the Bot API (4xx other than 429); a 429, a timeout or a
     * 5xx on either call is `Unknown` - the caller leaves the row for later instead of halting the broadcast or marking the recipient.
     */
    public function probe(Broadcast $broadcast): SourceState
    {
        $source = self::source($broadcast);
        if ($source === null) {
            return SourceState::Unavailable;
        }

        try {
            $chat = $this->telegram->getChat($source);
        } catch (TelegramApiException $e) {
            return $this->undecided($broadcast, 'getChat', $e);
        }

        if (! $chat->isChannel()) {
            return SourceState::Unavailable;
        }

        $botId = $this->members->botId();
        if ($botId === null) {
            return SourceState::Available;
        }

        try {
            $status = $this->telegram->getChatMember($chat->id, $botId)->status;
        } catch (TelegramApiException $e) {
            return $this->undecided($broadcast, 'getChatMember', $e);
        }

        return in_array($status, self::ADMIN_STATUSES, true) ? SourceState::Available : SourceState::Unavailable;
    }

    /** A refusal of a probe call: a definite 4xx (not a 429) says the source is gone; anything else says nothing. */
    private function undecided(Broadcast $broadcast, string $method, TelegramApiException $e): SourceState
    {
        if ($e->isApiResponse() && ! $e instanceof TelegramRateLimitedException) {
            Log::info('broadcasts.source_unavailable', ['broadcast_id' => $broadcast->id, 'method' => $method, 'error' => $e->getMessage()]);

            return SourceState::Unavailable;
        }

        Log::info('broadcasts.source_check_undecided', ['broadcast_id' => $broadcast->id, 'method' => $method, 'error' => $e->getMessage()]);

        return SourceState::Unknown;
    }

    /**
     * Whether a refusal of `forwardMessage` is beyond doubt about the RECIPIENT: the user blocked the bot, never started it, or the
     * account is gone. `forbidden` (a 403 with any other wording - "bot was kicked from the channel chat", "bot is not a member of the
     * channel chat", ...) and `chat_not_found` (a 400 that names no chat) may be about the source and go through {@see probe()}.
     */
    public static function aboutRecipient(TelegramForbiddenException $e): bool
    {
        return in_array($e->reason, [
            TelegramForbiddenException::REASON_BOT_BLOCKED,
            TelegramForbiddenException::REASON_NOT_STARTED,
            TelegramForbiddenException::REASON_USER_DEACTIVATED,
        ], true);
    }

    /** The source as the Bot API takes it: the numeric id once verified, else `@username` / `-100…` of the link. */
    public static function source(Broadcast $broadcast): int|string|null
    {
        if ($broadcast->source_chat_id !== null && $broadcast->source_chat_id !== 0) {
            return $broadcast->source_chat_id;
        }

        return self::link($broadcast)?->chat;
    }

    /** The link of the broadcast: the stored chat and message id, else the URL parsed again. */
    public static function link(Broadcast $broadcast): ?PostLink
    {
        if ($broadcast->source_chat !== null && $broadcast->source_chat !== '' && $broadcast->source_message_id !== null && $broadcast->source_message_id > 0) {
            return new PostLink($broadcast->source_chat, $broadcast->source_message_id, str_starts_with($broadcast->source_chat, '-'), (string) $broadcast->source_url);
        }

        return $broadcast->source_url === null ? null : PostLink::parse($broadcast->source_url);
    }

    /**
     * A definite refusal of `forwardMessage` that is about the source post (Bot API descriptions: "message to forward not found",
     * "MESSAGE_ID_INVALID", "message can't be forwarded"): the halt reason, or null when the refusal is the recipient's.
     *
     * @return BroadcastLaunchException::SOURCE_MISSING|BroadcastLaunchException::SOURCE_PROTECTED|null
     */
    public static function refusal(TelegramApiException $e): ?string
    {
        if (! $e->isApiResponse()) {
            return null;
        }

        $description = strtolower($e->getMessage());

        if (str_contains($description, 'message to forward not found') || str_contains($description, 'message_id_invalid')) {
            return BroadcastLaunchException::SOURCE_MISSING;
        }
        if (str_contains($description, "can't be forwarded") || str_contains($description, 'cannot be forwarded')) {
            return BroadcastLaunchException::SOURCE_PROTECTED;
        }

        return null;
    }
}
