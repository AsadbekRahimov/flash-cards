<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Enums;

/**
 * `broadcasts.kind` (docs/41 §3): `message` - the administrator's own text (ru + uz) with an optional picture and one URL button;
 * `forward` - a post of the owner's channel forwarded as it is (`forwardMessage`, "Forwarded from …" header, no button possible).
 */
enum BroadcastKind: string
{
    case Message = 'message';
    case Forward = 'forward';
}
