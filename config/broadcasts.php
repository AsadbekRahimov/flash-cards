<?php

declare(strict_types=1);

/*
 * Announcements from /admin (docs/41): a message with an optional picture and one URL button, or a channel post forwarded, to the
 * learners' private chats and/or the groups with the bot. One delivery row per recipient, sent at most once. The same knobs as
 * config/polls.php: the two broadcasts share the bulk ceiling of the bot (TelegramMessageRateLimiter::reserveGlobalBelow).
 */
return [
    // Queue of SendBroadcastBatchJob: the bulk queue (one worker in production, shared with the poll chains and TTS).
    'queue' => env('BROADCASTS_QUEUE', 'low'),

    // The broadcast sends only while the WHOLE bot is below this many messages per second (all bulk senders together), and not at
    // all for a moment after any other sender was refused a slot. Capped by TELEGRAM_OUTBOUND_GLOBAL_PER_SECOND. 0 = no ceiling (tests).
    'send_per_second' => (int) env('BROADCASTS_SEND_PER_SECOND', 15),

    // Job chains started at launch (slots 0..workers-1, one queued job per slot at most).
    'workers' => (int) env('BROADCASTS_WORKERS', 2),

    // Rows a job leases at once, and how long it sends before it hands on to a fresh job (the worker's timeout is 120 s).
    'batch_size' => (int) env('BROADCASTS_BATCH_SIZE', 100),
    'batch_seconds' => (int) env('BROADCASTS_BATCH_SECONDS', 30),

    // A leased row nobody sent comes back to the other workers after this long (a crashed worker). Longer than a batch.
    'lease_seconds' => (int) env('BROADCASTS_LEASE_SECONDS', 300),

    // `broadcasts:sweep`: a row left in `sending` longer than this becomes `unknown` (never sent again).
    'stuck_minutes' => (int) env('BROADCASTS_STUCK_MINUTES', 15),

    // The broadcast's deadline from the launch: nothing is sent after it, what is left is skipped (`expired`).
    'ttl_hours' => (int) env('BROADCASTS_TTL_HOURS', 24),

    // Learner / group ids per INSERT of the launch (a range of ids).
    'insert_chunk' => (int) env('BROADCASTS_INSERT_CHUNK', 2000),

    // The fuse of a batch: this many messages in a row refused by Telegram with one and the same 4xx (a button URL it rejects, ...)
    // stop the broadcast (`repeated_refusals`, reported once) instead of failing every row. Counted within one batch, reset by a
    // delivered message; keep it below `batch_size`. 0 = off.
    'max_repeated_refusals' => (int) env('BROADCASTS_MAX_REPEATED_REFUSALS', 20),

    // The picture: JPEG or PNG, at most this many KB, on the private disk `local` under `broadcasts/`.
    'image_max_kb' => (int) env('BROADCASTS_IMAGE_MAX_KB', 5120),

    // `broadcasts:prune`: the delivery rows of a broadcast finished or stopped longer ago than this go (their totals stay on the
    // broadcast), in chunks of `prune_chunk` rows per statement.
    'retention_days' => (int) env('BROADCASTS_RETENTION_DAYS', 180),
    'prune_chunk' => (int) env('BROADCASTS_PRUNE_CHUNK', 5000),
];
