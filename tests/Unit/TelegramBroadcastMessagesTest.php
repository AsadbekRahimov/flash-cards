<?php

declare(strict_types=1);

use App\Domain\Telegram\DTO\ChatInfo;
use App\Domain\Telegram\Exceptions\TelegramApiException;
use App\Domain\Telegram\Exceptions\TelegramChatMigratedException;
use App\Domain\Telegram\Exceptions\TelegramForbiddenException;
use App\Domain\Telegram\Exceptions\TelegramRateLimitedException;
use App\Domain\Telegram\Services\IrazasyedTelegramClient;
use App\Domain\Telegram\Services\TelegramKeyboardFactory;
use App\Domain\Telegram\Services\TelegramMessageRateLimiter;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Telegram\Bot\Api;
use Telegram\Bot\Exceptions\TelegramResponseException;
use Telegram\Bot\TelegramRequest;
use Telegram\Bot\TelegramResponse;

/*
 * docs/41 §5.1: the Telegram base of the announcements - `forwardMessage()` (the three parameters as a form, the `message_id` of
 * the copy back; 403 and "chat not found" → Forbidden, 429 → retry_after, a 400 about the source stays a definite refusal with
 * Telegram's description, a group migrated to a supergroup is followed once) and `getChat()` (the id, type, title and username
 * back; a refusal is NEVER mapped to Forbidden). The SDK double records every `post()` and answers with the bodies the Bot API sends.
 */

const BROADCAST_API_TOKEN = '123456789:AAHbroadcastbroadcastbroadcastbr0042';

beforeEach(function (): void {
    Cache::flush();
});

/** @param list<Throwable|string> $script */
function broadcastApiSdk(array $script): Api
{
    return new class($script) extends Api
    {
        /** @var list<array{endpoint: string, params: array<array-key, mixed>}> */
        public array $calls = [];

        /** @param list<Throwable|string> $script */
        public function __construct(private array $script)
        {
            parent::__construct(BROADCAST_API_TOKEN);
        }

        /** @param array<array-key, mixed> $params */
        public function post(string $endpoint, array $params = [], bool $fileUpload = false): TelegramResponse
        {
            $this->calls[] = ['endpoint' => $endpoint, 'params' => $params];

            $outcome = array_shift($this->script) ?? '{"ok":true,"result":true}';
            if ($outcome instanceof Throwable) {
                throw $outcome;
            }

            return new TelegramResponse(new TelegramRequest(BROADCAST_API_TOKEN, 'POST', $endpoint, $params), new Response(200, [], $outcome));
        }
    };
}

function broadcastApiClient(Api $sdk): IrazasyedTelegramClient
{
    return new IrazasyedTelegramClient($sdk, new TelegramKeyboardFactory, new TelegramMessageRateLimiter);
}

/** @param array<string, mixed> $body */
function broadcastApiRefusal(int $status, array $body, string $endpoint = 'forwardMessage'): TelegramResponseException
{
    return new TelegramResponseException(new TelegramResponse(
        new TelegramRequest(BROADCAST_API_TOKEN, 'POST', $endpoint),
        new Response($status, [], json_encode($body, JSON_THROW_ON_ERROR)),
    ));
}

function broadcastForwardAnswer(int $messageId = 777): string
{
    return json_encode(['ok' => true, 'result' => [
        'message_id' => $messageId,
        'chat' => ['id' => 555, 'type' => 'private'],
        'forward_origin' => ['type' => 'channel', 'chat' => ['id' => -1001234567890, 'type' => 'channel', 'title' => 'News'], 'message_id' => 123],
        'text' => 'The post',
    ]], JSON_THROW_ON_ERROR);
}

function broadcastCaught(Closure $call): Throwable
{
    try {
        $call();
    } catch (Throwable $e) {
        return $e;
    }

    throw new RuntimeException('expected an exception');
}

// --- forwardMessage ------------------------------------------------------------------------------------------------------

it('forwards a channel post by username and answers the message id of the copy', function (): void {
    $sdk = broadcastApiSdk([broadcastForwardAnswer(777)]);

    $sent = broadcastApiClient($sdk)->forwardMessage(555, '@muhrla_news', 123);

    expect($sent->messageId)->toBe(777)
        ->and($sent->photoFileId)->toBeNull()
        ->and($sdk->calls)->toHaveCount(1)
        ->and($sdk->calls[0]['endpoint'])->toBe('forwardMessage')
        ->and($sdk->calls[0]['params'])->toBe(['chat_id' => 555, 'from_chat_id' => '@muhrla_news', 'message_id' => 123]);
});

it('maps a 403 and a 400 "chat not found" of a forward to Forbidden, a 429 to the rate limit, and keeps a source refusal as a 400', function (): void {
    $client = broadcastApiClient(broadcastApiSdk([
        broadcastApiRefusal(403, ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user']),
        broadcastApiRefusal(400, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: chat not found']),
        broadcastApiRefusal(429, ['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests: retry after 7', 'parameters' => ['retry_after' => 7]]),
        broadcastApiRefusal(400, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: message to forward not found']),
        broadcastApiRefusal(400, ['ok' => false, 'error_code' => 400, 'description' => "Bad Request: message can't be forwarded"]),
    ]));

    $blocked = broadcastCaught(fn () => $client->forwardMessage(1, '@c', 1));
    $notFound = broadcastCaught(fn () => $client->forwardMessage(1, '@c', 1));
    $limited = broadcastCaught(fn () => $client->forwardMessage(1, '@c', 1));
    $missing = broadcastCaught(fn () => $client->forwardMessage(1, '@c', 1));
    $protected = broadcastCaught(fn () => $client->forwardMessage(1, '@c', 1));

    expect($blocked)->toBeInstanceOf(TelegramForbiddenException::class)
        ->and($blocked->reason)->toBe(TelegramForbiddenException::REASON_BOT_BLOCKED)
        ->and($notFound)->toBeInstanceOf(TelegramForbiddenException::class)
        ->and($notFound->reason)->toBe(TelegramForbiddenException::REASON_CHAT_NOT_FOUND)
        ->and($limited)->toBeInstanceOf(TelegramRateLimitedException::class)
        ->and($limited->retryAfter)->toBe(7)
        ->and($missing)->toBeInstanceOf(TelegramApiException::class)->not->toBeInstanceOf(TelegramForbiddenException::class)
        ->and($missing->isApiResponse())->toBeTrue()
        ->and(strtolower($missing->getMessage()))->toContain('message to forward not found')
        ->and($protected->isApiResponse())->toBeTrue()
        ->and(strtolower($protected->getMessage()))->toContain("can't be forwarded")
        ->and($missing->getMessage())->not->toContain(BROADCAST_API_TOKEN);
});

it('follows a group migrated to a supergroup once when forwarding', function (): void {
    $sdk = broadcastApiSdk([
        broadcastApiRefusal(400, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: group chat was upgraded to a supergroup chat', 'parameters' => ['migrate_to_chat_id' => -1009]]),
        broadcastForwardAnswer(8),
    ]);
    // The move of the group row is best effort (reported when it fails, as in the poll tests): the repeat does not depend on it.
    expect(broadcastApiClient($sdk)->forwardMessage(-9, '@c', 1)->messageId)->toBe(8)
        ->and(array_column($sdk->calls, 'endpoint'))->toBe(['forwardMessage', 'forwardMessage'])
        ->and($sdk->calls[1]['params']['chat_id'])->toBe(-1009);
});

it('treats a forward answer without a message id as a transport failure (it may have been posted)', function (): void {
    $client = broadcastApiClient(broadcastApiSdk(['{"ok":true,"result":{"chat":{"id":5,"type":"private"}}}']));

    $e = broadcastCaught(fn () => $client->forwardMessage(5, '@c', 1));

    expect($e)->toBeInstanceOf(TelegramApiException::class)
        ->and($e)->not->toBeInstanceOf(TelegramChatMigratedException::class)
        ->and($e->isApiResponse())->toBeFalse();
});

// --- getChat -------------------------------------------------------------------------------------------------------------

it('reads a chat by username: id, type, title, username', function (): void {
    $sdk = broadcastApiSdk([json_encode(['ok' => true, 'result' => ['id' => -1001234567890, 'type' => 'channel', 'title' => 'Muhrla News', 'username' => 'muhrla_news']], JSON_THROW_ON_ERROR)]);

    $chat = broadcastApiClient($sdk)->getChat('@muhrla_news');

    expect($chat)->toBeInstanceOf(ChatInfo::class)
        ->and($chat->id)->toBe(-1001234567890)
        ->and($chat->type)->toBe('channel')
        ->and($chat->isChannel())->toBeTrue()
        ->and($chat->title)->toBe('Muhrla News')
        ->and($chat->username)->toBe('muhrla_news')
        ->and($sdk->calls[0])->toBe(['endpoint' => 'getChat', 'params' => ['chat_id' => '@muhrla_news']]);
});

it('never maps a refusal of getChat to Forbidden, and refuses an answer without an id', function (): void {
    $client = broadcastApiClient(broadcastApiSdk([
        broadcastApiRefusal(400, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: chat not found'], 'getChat'),
        broadcastApiRefusal(403, ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot is not a member of the channel chat'], 'getChat'),
        '{"ok":true,"result":{"type":"channel"}}',
    ]));

    $notFound = broadcastCaught(fn () => $client->getChat('@gone'));
    $forbidden = broadcastCaught(fn () => $client->getChat(-1001));
    $noId = broadcastCaught(fn () => $client->getChat(-1002));

    expect($notFound)->toBeInstanceOf(TelegramApiException::class)->not->toBeInstanceOf(TelegramForbiddenException::class)
        ->and($notFound->isApiResponse())->toBeTrue()
        ->and($forbidden)->toBeInstanceOf(TelegramApiException::class)->not->toBeInstanceOf(TelegramForbiddenException::class)
        ->and($noId)->toBeInstanceOf(TelegramApiException::class)
        ->and($noId->isApiResponse())->toBeFalse();
});
