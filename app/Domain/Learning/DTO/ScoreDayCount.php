<?php

declare(strict_types=1);

namespace App\Domain\Learning\DTO;

use App\Domain\Engagement\Enums\ScoreCategory;

/**
 * One count (weekly or monthly) of the learner's rating day after an answer was credited (docs/32 §2.4, §8.1 `score.today`, docs/44 §4):
 * the points and the slots used, under the category and the rules version of its period. `points` is the whole of the count (the word
 * points and the practice points); `cap` bounds the word points alone, the practice sits on top of it (docs/44 §2.2). The limits are null
 * for a count that is still on the v1 rules (version 1: nothing is counted there).
 */
final readonly class ScoreDayCount
{
    public function __construct(
        public ScoreCategory $category,
        public int $version,
        public int $points,
        public ?int $cap,
        public int $newUsed,
        public ?int $newLimit,
        public int $reviewUsed,
        public ?int $reviewLimit,
        public int $practicePoints = 0,
        public int $practiceSessions = 0,
        public ?int $practiceSessionsLimit = null,
        public ?int $practicePerSession = null,
    ) {}

    /** The word points of the count: what `cap` bounds. */
    public function wordPoints(): int
    {
        return $this->points - $this->practicePoints;
    }

    /** The most the count can hold: the cap of the words and the practice on top; null on v1. */
    public function dayMax(): ?int
    {
        return $this->cap === null ? null : $this->cap + $this->practiceMax();
    }

    /** The most the practice can add to the count (0 on v1). */
    public function practiceMax(): int
    {
        return (int) $this->practiceSessionsLimit * (int) $this->practicePerSession;
    }

    /**
     * The count as the API shows it everywhere - the answer (`score.today`), "Today" (`score_today`), the finish (`score_session.today`):
     * `points` / `cap` - the WHOLE count and the most it can hold (the cap of the words plus the practice), `words` - the word part under
     * its own cap (what "the day is at its cap" means), `practice` - the practice part (docs/44 §4; review finding 2: one meaning).
     *
     * @return array{points: int, cap: int|null, category: string, words: array{points: int, cap: int|null}, new: array{0: int, 1: int|null}, review: array{0: int, 1: int|null}, practice: array{points: int, max: int|null, sessions: array{0: int, 1: int|null}}}
     */
    public function toArray(): array
    {
        return [
            'points' => $this->points,
            'cap' => $this->dayMax(),
            'category' => $this->category->value,
            'words' => ['points' => $this->wordPoints(), 'cap' => $this->cap],
            'new' => [$this->newUsed, $this->newLimit],
            'review' => [$this->reviewUsed, $this->reviewLimit],
            'practice' => ['points' => $this->practicePoints, 'max' => $this->cap === null ? null : $this->practiceMax(), 'sessions' => [$this->practiceSessions, $this->practiceSessionsLimit]],
        ];
    }
}
