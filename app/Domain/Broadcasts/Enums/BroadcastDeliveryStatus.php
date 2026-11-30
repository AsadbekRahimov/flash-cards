<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Enums;

/**
 * `broadcast_deliveries.status` (docs/41 §4.4), the same life as a poll delivery: `pending` - waits for its batch; `sending` -
 * taken by a worker (one conditional UPDATE from `pending`), the message may be on its way; then one of the final ones: `sent`,
 * `skipped` (the recipient became unreachable / the group ineligible before the send, the broadcast was stopped or expired),
 * `forbidden` (403 / chat not found: the learner blocked the bot, the bot was removed from the group), `failed` (another
 * definite refusal) and `unknown` (left in `sending` by a crashed job and swept - never sent again). A 429 puts the row back to `pending`.
 */
enum BroadcastDeliveryStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Sent = 'sent';
    case Skipped = 'skipped';
    case Forbidden = 'forbidden';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
