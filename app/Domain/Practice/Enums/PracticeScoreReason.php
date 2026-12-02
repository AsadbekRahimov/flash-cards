<?php

declare(strict_types=1);

namespace App\Domain\Practice\Enums;

/**
 * Why a finished practice session earned what it earned (docs/44 §2.2, §3.2; `summary.rating.reason`):
 *
 *   credited  — a credit was written and added points in at least one count (or every count of the day is still on the v1 rules:
 *               recorded, nothing shown);
 *   limit     — a credit was written but the paid sessions of the day are spent in every v2 count: 0 points, the session is journaled;
 *   nothing   — the session earned nothing (no first-try right element): nothing written, no slot taken;
 *   unpaid    — the session is not paid by the rules: a retry of the mistakes, a session dropped before its end (expired / replaced);
 *   already   — the session has its credit (the unique index on `source_id`): nothing written twice;
 *   off       — the points are off (`leagues.scoring.mode = off`, no valid version, the practice switched off).
 */
enum PracticeScoreReason: string
{
    case Credited = 'credited';
    case Limit = 'limit';
    case Nothing = 'nothing';
    case Unpaid = 'unpaid';
    case Already = 'already';
    case Off = 'off';
}
