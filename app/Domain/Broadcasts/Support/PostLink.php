<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Support;

/**
 * A link to a post of a Telegram channel, read strictly (docs/41 §2.4):
 *  - `t.me/<channel>/<id>` (also `telegram.me`, `https://`, `www.`, the web preview `t.me/s/<channel>/<id>`, a query like
 *    `?single` or `?comment=…` dropped) → chat `@<channel>`;
 *  - `t.me/c/<internal id>/<id>` (a private channel) → chat `-100<internal id>`;
 *  - a topic / thread link `…/<thread>/<id>` → the LAST number is the message id.
 * A channel name is 5-32 characters `[A-Za-z0-9_]` starting with a letter. Invite links (`t.me/+…`, `joinchat`), a channel link
 * without a post number, `tg://` → null.
 */
final readonly class PostLink
{
    private const HOSTS = ['t.me', 'telegram.me', 'www.t.me', 'www.telegram.me'];

    public function __construct(
        /** `@username` of a public channel, or `-100…` of a private one (as `chat_id` / `from_chat_id` of the Bot API). */
        public string $chat,
        public int $messageId,
        public bool $private,
        public string $url,
    ) {}

    /** The link as an `href`: the URL as typed, with `https://` in front when it came without a scheme (`t.me/x/1` is relative otherwise). */
    public function href(): string
    {
        return self::withScheme(trim($this->url));
    }

    public static function parse(string $url): ?self
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 255) {
            return null;
        }

        $withScheme = self::withScheme($url);
        $parts = parse_url($withScheme);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }
        if (! in_array(strtolower((string) ($parts['host'] ?? '')), self::HOSTS, true)) {
            return null;
        }

        $segments = array_values(array_filter(explode('/', (string) ($parts['path'] ?? '')), static fn (string $s): bool => $s !== ''));
        if ($segments !== [] && $segments[0] === 's') {
            array_shift($segments); // the web preview form: t.me/s/<channel>/<id>
        }

        if (count($segments) < 2) {
            return null;
        }

        $private = $segments[0] === 'c';
        if ($private) {
            array_shift($segments);
            if (count($segments) < 2 || preg_match('/\A[1-9][0-9]{0,15}\z/', $segments[0]) !== 1) {
                return null;
            }
            $chat = '-100'.$segments[0];
        } else {
            if (preg_match('/\A[A-Za-z][A-Za-z0-9_]{4,31}\z/', $segments[0]) !== 1) {
                return null;
            }
            $chat = '@'.$segments[0];
        }

        // The message id: the last segment; a thread / topic id may sit between (every one a number).
        $numbers = array_slice($segments, 1);
        if (count($numbers) > 2) {
            return null;
        }
        foreach ($numbers as $n) {
            if (preg_match('/\A[1-9][0-9]{0,11}\z/', $n) !== 1) {
                return null;
            }
        }

        return new self($chat, (int) end($numbers), $private, $url);
    }

    private static function withScheme(string $url): string
    {
        return preg_match('~^[a-z][a-z0-9+.-]*://~i', $url) === 1 ? $url : 'https://'.$url;
    }
}
