<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Enums;

use App\Domain\Broadcasts\Services\BroadcastSourceChecker;

/**
 * What {@see BroadcastSourceChecker::probe()} found out about the source channel of a forward during the broadcast (docs/41 §2.4):
 *  - `Available` - the channel is there, it is a channel, the bot is its administrator: a refusal of `forwardMessage` is the recipient's;
 *  - `Unavailable` - Telegram ANSWERED (4xx, not 429) that the channel cannot be seen, is not a channel, or the bot is not its
 *    administrator any more: the broadcast halts (`source_unavailable`), nobody is marked;
 *  - `Unknown` - the check itself did not get an answer (429, a timeout, 5xx): nothing can be concluded, the row waits, the chain goes on.
 */
enum SourceState: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';
    case Unknown = 'unknown';
}
