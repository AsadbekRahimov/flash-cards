<?php

declare(strict_types=1);

use App\Domain\Broadcasts\Support\PostLink;

/*
 * docs/41 §2.4: the link to a channel post read strictly - public channels by username (with and without the scheme, `www`,
 * `telegram.me`, the web preview `t.me/s/…`, a query dropped), private channels `t.me/c/<id>/<id>` → `-100<id>`, a thread / topic
 * link takes the last number; invite links, a channel without a post number, other hosts and schemes → null.
 */

it('reads a public channel post link in its forms', function (string $url): void {
    $link = PostLink::parse($url);

    expect($link)->not->toBeNull()
        ->and($link?->chat)->toBe('@muhrla_news')
        ->and($link?->messageId)->toBe(123)
        ->and($link?->private)->toBeFalse()
        ->and($link?->url)->toBe(trim($url));
})->with([
    'https://t.me/muhrla_news/123',
    'http://t.me/muhrla_news/123',
    't.me/muhrla_news/123',
    'https://www.t.me/muhrla_news/123/',
    'https://telegram.me/muhrla_news/123',
    'https://t.me/s/muhrla_news/123',
    'https://t.me/muhrla_news/123?single',
    'https://t.me/muhrla_news/123?comment=55&thread=7',
    '  https://t.me/muhrla_news/123  ',
    'https://T.ME/muhrla_news/123',
]);

it('reads a private channel post link as -100<id>', function (): void {
    $link = PostLink::parse('https://t.me/c/1234567890/77');

    expect($link?->chat)->toBe('-1001234567890')
        ->and($link?->messageId)->toBe(77)
        ->and($link?->private)->toBeTrue();
});

it('takes the last number of a thread or topic link as the message id', function (): void {
    expect(PostLink::parse('https://t.me/c/1234567890/45/678')?->messageId)->toBe(678)
        ->and(PostLink::parse('https://t.me/muhrla_news/45/678')?->messageId)->toBe(678)
        ->and(PostLink::parse('https://t.me/muhrla_news/45/678')?->chat)->toBe('@muhrla_news');
});

it('refuses what is not a link to a post', function (string $url): void {
    expect(PostLink::parse($url))->toBeNull();
})->with([
    'no post number' => 'https://t.me/muhrla_news',
    'invite link' => 'https://t.me/+AbCdEf123',
    'joinchat' => 'https://t.me/joinchat/AbCdEf123',
    'bot start' => 'https://t.me/muhrla_bot?start=abc',
    'tg scheme' => 'tg://resolve?domain=muhrla_news&post=123',
    'other host' => 'https://example.com/muhrla_news/123',
    'ftp' => 'ftp://t.me/muhrla_news/123',
    'short name' => 'https://t.me/abc/123',
    'name starting with a digit' => 'https://t.me/1news/123',
    'name with a dash' => 'https://t.me/muhrla-news/123',
    'zero message id' => 'https://t.me/muhrla_news/0',
    'non-numeric id' => 'https://t.me/muhrla_news/abc',
    'three numbers' => 'https://t.me/muhrla_news/1/2/3',
    'private without id' => 'https://t.me/c/1234567890',
    'private with a bad chat' => 'https://t.me/c/abc/123',
    'empty' => '',
    'spaces' => '   ',
    'too long' => 'https://t.me/muhrla_news/'.str_repeat('1', 300),
]);

it('gives the link as an absolute href, adding https:// only when the link came without a scheme', function (string $url, string $href): void {
    expect(PostLink::parse($url)?->href())->toBe($href);
})->with([
    'bare' => ['t.me/muhrla_news/123', 'https://t.me/muhrla_news/123'],
    'bare with spaces' => ['  t.me/muhrla_news/123 ', 'https://t.me/muhrla_news/123'],
    'https kept' => ['https://t.me/muhrla_news/123?single', 'https://t.me/muhrla_news/123?single'],
    'http kept' => ['http://telegram.me/muhrla_news/123', 'http://telegram.me/muhrla_news/123'],
    'private' => ['t.me/c/1234567890/77', 'https://t.me/c/1234567890/77'],
]);
