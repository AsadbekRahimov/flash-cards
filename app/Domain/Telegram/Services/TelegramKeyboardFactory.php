<?php

declare(strict_types=1);

namespace App\Domain\Telegram\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TelegramKeyboardFactory
{
    /**
     * @return array{inline_keyboard:list<list<array{text:string,web_app:array{url:string}}>>}
     */
    public function webAppButton(string $text, string $url): array
    {
        return [
            'inline_keyboard' => [[
                [
                    'text' => $text,
                    'web_app' => ['url' => $url],
                ],
            ]],
        ];
    }

    /**
     * Plain URL button: the only kind of button a Mini App link can be in a group chat.
     *
     * @return array{inline_keyboard:list<list<array{text:string,url:string}>>}
     */
    public function urlButton(string $text, string $url): array
    {
        return [
            'inline_keyboard' => [[
                [
                    'text' => $text,
                    'url' => $url,
                ],
            ]],
        ];
    }
}
