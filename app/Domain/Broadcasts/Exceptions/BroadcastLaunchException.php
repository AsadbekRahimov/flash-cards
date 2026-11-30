<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Exceptions;

use RuntimeException;

/**
 * An announcement that cannot go out as it is (docs/41 §5.2): the launch or the test send refuses it before anything is sent.
 * `$reason` is a stable code for the notification of `/admin` (`admin.broadcasts.errors.<reason>`, B2).
 */
final class BroadcastLaunchException extends RuntimeException
{
    /** The administrator has no Telegram account linked: nowhere to send the test. */
    public const NO_TELEGRAM = 'no_telegram';

    /** The broadcast is sent or cancelled: no test send any more. */
    public const FINISHED = 'finished';

    /** No test send reached the administrator yet: the launch is refused. */
    public const UNTESTED = 'untested';

    /** Neither the learners nor the groups are ticked. */
    public const NO_RECIPIENTS = 'no_recipients';

    /** The text is empty in a language, or over Telegram's limit (1 024 with a picture, 4 096 without) in one of them. */
    public const TOO_LONG = 'too_long';

    /** The picture is not on the private disk (or cannot be read); also the code of the rows skipped when it vanished mid-broadcast. */
    public const IMAGE_MISSING = 'image_missing';

    /** The button is half filled, its label too long, or its URL is not http(s). */
    public const BUTTON_INVALID = 'button_invalid';

    /** A forwarded post cannot carry a button (`forwardMessage` has no `reply_markup`). */
    public const BUTTON_FORBIDDEN = 'button_forbidden';

    /** The link is not a link to a post (`t.me/<channel>/<id>` or `t.me/c/<id>/<id>`), or a forward has no source. */
    public const SOURCE_INVALID = 'source_invalid';

    /** `getChat` of the source failed: the bot cannot see the channel (or it does not exist). Also a halt code. */
    public const SOURCE_UNAVAILABLE = 'source_unavailable';

    /** The source is not a channel (a group, a user). */
    public const SOURCE_NOT_CHANNEL = 'source_not_channel';

    /** The bot is not an administrator of the channel (the owner's requirement, docs/41 §2.4). */
    public const NOT_CHANNEL_ADMIN = 'not_channel_admin';

    /** "message to forward not found": the post was deleted or the id is wrong. Also a halt code. */
    public const SOURCE_MISSING = 'source_missing';

    /** "message can't be forwarded": the channel forbids saving its content. Also a halt code. */
    public const SOURCE_PROTECTED = 'source_protected';

    /**
     * Telegram refused `broadcasts.max_repeated_refusals` messages in a row with one and the same 4xx (the button's URL, the text, ...
     * is refused for everybody): the broadcast halts instead of failing every row. A halt code only (the test send catches it earlier).
     */
    public const REPEATED_REFUSALS = 'repeated_refusals';

    private function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function because(string $reason): self
    {
        return new self($reason, 'The broadcast cannot be sent: '.$reason.'.');
    }
}
