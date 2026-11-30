<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Support;

use App\Domain\Telegram\Services\PollMessenger;
use InvalidArgumentException;

/**
 * `broadcasts.button` read strictly (docs/41 §3): `{label: {ru, uz}, url}` - both labels (≤ {@see LABEL_MAX} characters) and an
 * http(s) URL (≤ {@see URL_MAX}), or nothing at all. Anything in between is an error of the form, not a silent default.
 */
final readonly class BroadcastButton
{
    public const LABEL_MAX = 40;

    public const URL_MAX = 1000;

    /** @param array{ru: string, uz: string} $label */
    public function __construct(
        public array $label,
        public string $url,
    ) {}

    /**
     * @return self|null null when no button is set (null, [], or every field empty)
     *
     * @throws InvalidArgumentException a button that is set but wrong (half filled, too long, not http(s))
     */
    public static function from(mixed $button): ?self
    {
        if ($button === null) {
            return null;
        }
        if (! is_array($button)) {
            throw new InvalidArgumentException('The button must be an object {label: {ru, uz}, url}.');
        }

        $labels = is_array($button['label'] ?? null) ? $button['label'] : [];
        $ru = trim((string) ($labels['ru'] ?? ''));
        $uz = trim((string) ($labels['uz'] ?? ''));
        $url = trim((string) ($button['url'] ?? ''));

        if ($ru === '' && $uz === '' && $url === '') {
            return null;
        }
        if ($ru === '' || $uz === '' || $url === '') {
            throw new InvalidArgumentException('A button needs both labels and the URL.');
        }
        if (mb_strlen($ru) > self::LABEL_MAX || mb_strlen($uz) > self::LABEL_MAX) {
            throw new InvalidArgumentException('A button label is longer than '.self::LABEL_MAX.' characters.');
        }
        if (strlen($url) > self::URL_MAX || ! self::validUrl($url)) {
            throw new InvalidArgumentException('The button URL must be an http(s) address.');
        }

        return new self(['ru' => $ru, 'uz' => $uz], $url);
    }

    public function label(string $locale): string
    {
        return $this->label[PollMessenger::locale($locale)];
    }

    /** @return array{label: array{ru: string, uz: string}, url: string} */
    public function toArray(): array
    {
        return ['label' => $this->label, 'url' => $this->url];
    }

    private static function validUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
