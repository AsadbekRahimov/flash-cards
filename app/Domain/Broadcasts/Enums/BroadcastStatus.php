<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Enums;

/**
 * `broadcasts.status` (docs/41 §3): `draft` → `sending` (launched, the deliveries are inserted and going out) → `sent` (no delivery
 * is pending or sending any more); `cancelled` - stopped from `draft` or `sending`, by an administrator or by the broadcast itself
 * (the picture or the source post vanished). No `closed`: an announcement takes no answers.
 */
enum BroadcastStatus: string
{
    case Draft = 'draft';
    case Sending = 'sending';
    case Sent = 'sent';
    case Cancelled = 'cancelled';
}
