<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Enums;

/**
 * `score_credits.kind` (docs/28, docs/32 §3.3, docs/44 §2): the first confirmation of a new word (in the review of the lesson only), a
 * repetition on time, a repetition after an interval of at least `long_interval_days` - the points of each are the rules version's
 * (`leagues.scoring.versions.*.points`) - and a finished practice session, whose points are its own first-try right elements
 * (`score_credits.raw_points`) under the practice limits of the category.
 */
enum ScoreKind: string
{
    case New = 'new';
    case Review = 'review';
    case Long = 'long';
    case Practice = 'practice';

    /** A credit of a word (one lexeme, one a day), as opposed to the credit of a practice session. */
    public function isWord(): bool
    {
        return $this !== self::Practice;
    }
}
