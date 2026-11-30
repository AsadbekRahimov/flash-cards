<?php

declare(strict_types=1);

namespace App\Domain\Telegram\DTO;

use App\Domain\Telegram\Exceptions\TelegramApiException;

/**
 * What `getChat` answers (docs/41 §5.1): the numeric id (by which a channel named by `@username` is addressed from then on, whatever
 * it is renamed to), the type (`private`, `group`, `supergroup`, `channel`), the title and the username when there are any.
 */
final readonly class ChatInfo
{
    public function __construct(
        public int $id,
        public string $type,
        public ?string $title = null,
        public ?string $username = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $chat  a `Chat` / `ChatFullInfo` object of the Bot API
     *
     * @throws TelegramApiException when Telegram said ok but the answer carried no id
     */
    public static function fromArray(array $chat): self
    {
        $id = $chat['id'] ?? null;
        if (! is_int($id) || $id === 0) {
            throw new TelegramApiException('Telegram API request failed (getChat): the answer carried no chat id');
        }

        return new self(
            $id,
            is_string($chat['type'] ?? null) ? $chat['type'] : '',
            is_string($chat['title'] ?? null) ? $chat['title'] : null,
            is_string($chat['username'] ?? null) ? $chat['username'] : null,
        );
    }

    public function isChannel(): bool
    {
        return $this->type === 'channel';
    }
}
