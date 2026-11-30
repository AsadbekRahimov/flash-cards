<?php

declare(strict_types=1);

namespace App\Domain\Engagement\DTO;

/**
 * The daily limits of one category in one rules version (docs/28 «Лимиты и периоды», docs/44 §2.2): distinct new words, distinct
 * repetitions, the day cap of the WORD points, and the practice - how many finished sessions a day pay and the most one pays. The
 * practice points come on top of `dayCap`: the most a day can hold is {@see dayMax()}.
 */
final readonly class ScoreLimits
{
    public function __construct(
        public int $new,
        public int $review,
        public int $dayCap,
        public int $practiceSessions = 0,
        public int $practicePerSession = 0,
    ) {}

    /** The most the practice of a day can add. */
    public function practiceMax(): int
    {
        return $this->practiceSessions * $this->practicePerSession;
    }

    /** The most a day can hold in this count: the word points under the cap and the practice on top. */
    public function dayMax(): int
    {
        return $this->dayCap + $this->practiceMax();
    }
}
