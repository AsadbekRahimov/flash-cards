<?php

declare(strict_types=1);

namespace App\Domain\Practice\DTO;

use App\Domain\Learning\DTO\ScoreDayCount;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\Enums\PracticeScoreReason;

/**
 * What the rating points made of one finished practice session ({@see SessionScoreRecorder::recordSession()}, docs/44 §3.2):
 *
 *   earned                 — the first-try right elements of the session (what it was worth before the limits);
 *   weekAdded / monthAdded — what each count really got (the paid sessions of the day and the most a session pays applied);
 *   week / month           — the counts of the rating day AFTER this session; null when nothing was written;
 *   visible                — the block may be shown to the learner (`live` and a count of the day on v2);
 *   firstCreditOfWeek / firstCreditOfDay — as for a word (the weekly placement after the commit follows `firstCreditOfDay`).
 */
final readonly class PracticeScoreOutcome
{
    public function __construct(
        public PracticeScoreReason $reason,
        public int $earned = 0,
        public int $weekAdded = 0,
        public int $monthAdded = 0,
        public ?ScoreDayCount $week = null,
        public ?ScoreDayCount $month = null,
        public bool $visible = false,
        public bool $firstCreditOfWeek = false,
        public bool $firstCreditOfDay = false,
    ) {}

    /** A session that wrote no credit. */
    public static function skipped(PracticeScoreReason $reason, int $earned = 0, bool $visible = false): self
    {
        return new self($reason, earned: $earned, visible: $visible);
    }

    /** A credit was journaled (with points or cut to 0 by the limits). */
    public function credited(): bool
    {
        return $this->reason === PracticeScoreReason::Credited || $this->reason === PracticeScoreReason::Limit;
    }

    /**
     * The columns of `practice_sessions` the finishing UPDATE writes (docs/44 §3.1): `rating_earned` always once settled;
     * `rating_week` / `rating_month` - what the count got, NULL for a count still on v1 (nothing counted there) and when nothing was written.
     *
     * @return array{rating_earned: int, rating_week: int|null, rating_month: int|null}
     */
    public function sessionColumns(): array
    {
        return [
            'rating_earned' => $this->earned,
            'rating_week' => $this->credited() && $this->week !== null && $this->week->version >= 2 ? $this->weekAdded : null,
            'rating_month' => $this->credited() && $this->month !== null && $this->month->version >= 2 ? $this->monthAdded : null,
        ];
    }
}
