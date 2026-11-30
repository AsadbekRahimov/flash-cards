<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Exceptions;

use App\Domain\Broadcasts\Services\BroadcastEditor;
use RuntimeException;

/**
 * The form of `/admin` asked {@see BroadcastEditor} for something an announcement cannot be (docs/41 §4.1, B3). Nothing is written.
 * `$reason` is a stable code the panel words (`admin.broadcasts.errors.<reason>`).
 */
final class BroadcastEditException extends RuntimeException
{
    /** The announcement went out or was stopped: only the internal title still changes. */
    public const LOCKED = 'locked';

    /** The internal title is empty or longer than {@see BroadcastEditor::TITLE_MAX}. */
    public const TITLE = 'title';

    /** The kind is neither `message` nor `forward`. */
    public const KIND = 'kind';

    /** The text is empty in a language, or over Telegram's limit (1 024 with a picture, 4 096 without) in one of them. */
    public const TEXT = 'text';

    /** The picture is not a stored upload of the form (`broadcasts/<random>.jpg|png` on the private disk). */
    public const IMAGE = 'image';

    /** The button is half filled, its label too long, or its URL is not http(s). */
    public const BUTTON = 'button';

    /** A forwarded post has a text, a picture or a button of its own: the post goes as it is. */
    public const FORWARD_CONTENT = 'forward_content';

    /** A forward without a link, or a link that is not a link to a channel post. */
    public const SOURCE = 'source';

    /** Neither the learners nor the groups are ticked. */
    public const RECIPIENTS = 'recipients';

    /** A language, a course or a region of the audience that does not exist. */
    public const AUDIENCE = 'audience';

    private function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function because(string $reason): self
    {
        return new self($reason, 'The broadcast cannot be saved: '.$reason.'.');
    }
}
