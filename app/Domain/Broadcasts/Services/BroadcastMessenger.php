<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Support\BroadcastButton;
use App\Domain\Telegram\Services\BotButtons;
use App\Domain\Telegram\Services\PollMessenger;
use App\Domain\Telegram\Support\TelegramText;
use App\Models\Broadcast;
use Illuminate\Container\Attributes\Scoped;

/**
 * What a recipient sees of an announcement of kind `message` (docs/41 §4.3): the text in the language of the delivery (the caption
 * when there is a picture), no `parse_mode` - nothing the administrator types becomes markup, Telegram makes the links clickable
 * itself - and the one URL button under it, built through {@see BotButtons} (the same look in a private chat and in a group).
 */
#[Scoped]
final class BroadcastMessenger
{
    public function __construct(private readonly BotButtons $buttons) {}

    /** The text of the message (the caption when the broadcast has a picture), in `$locale` or Russian. */
    public function text(Broadcast $broadcast, string $locale): string
    {
        $locale = PollMessenger::locale($locale);
        $texts = $broadcast->text ?? [];

        return trim((string) ($texts[$locale] ?? $texts['ru'] ?? ''));
    }

    /**
     * The keyboard of the one URL button, or null when the broadcast has none.
     *
     * @return array{inline_keyboard: list<list<array<string, mixed>>>}|null
     */
    public function keyboard(Broadcast $broadcast, string $locale, int|string $chatId): ?array
    {
        $button = BroadcastButton::from($broadcast->button);
        if ($button === null) {
            return null;
        }

        return $this->buttons->single($chatId, $this->buttons->url($button->label($locale), $button->url));
    }

    /**
     * Whether the text goes out in BOTH languages: not empty, within Telegram's limit (the caption's 1 024 with a picture, the
     * message's 4 096 without) in UTF-16 units. The launcher refuses a broadcast that does not fit, instead of a broadcast where
     * every send fails.
     */
    public function fits(Broadcast $broadcast): bool
    {
        $limit = $broadcast->hasPicture() ? TelegramText::CAPTION_LIMIT : TelegramText::MESSAGE_LIMIT;

        foreach (['ru', 'uz'] as $locale) {
            $text = $this->text($broadcast, $locale);
            if ($text === '' || ! TelegramText::fits($text, $limit)) {
                return false;
            }
        }

        return true;
    }
}
