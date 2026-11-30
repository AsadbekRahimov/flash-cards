<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Support\PostLink;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\DTO\ChatInfo;
use App\Domain\Telegram\Exceptions\TelegramApiException;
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
 *  - {@see available()} - during the broadcast, on an ambiguous 400 "chat not found" of `forwardMessage` (the recipient's chat or
 *    the source?): one `getChat` tells. The channel is gone → the broadcast halts, the learner is NOT marked unreachable.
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

    /** Whether the source channel can still be seen by the bot: one `getChat`, false on any refusal or outage. */
    public function available(Broadcast $broadcast): bool
    {
        $source = self::source($broadcast);
        if ($source === null) {
            return false;
        }

        try {
            return $this->telegram->getChat($source)->isChannel();
        } catch (TelegramApiException) {
            return false;
        }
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
