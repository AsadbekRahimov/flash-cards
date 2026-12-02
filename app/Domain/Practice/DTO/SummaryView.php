<?php

declare(strict_types=1);

namespace App\Domain\Practice\DTO;

/**
 * The summary of a finished solo session (docs/16 §6.4). `mismatches` is null outside pairs; `mistakes` is one row per
 * thing to repeat (pairs: one per word of `wrong_left`, `label` = "mother — мама"). `score`, `bestScore`, `isRecord` are a timed
 * session's (null elsewhere): `bestScore` is the learner's best NOW, `isRecord` whether THIS session set it. `rating` - the rating
 * points of the session (docs/44 §2.2, §4): null until the session is settled by the points (before the release, points off, the
 * periods still on v1).
 */
final readonly class SummaryView
{
    /**
     * @param  list<array{element_id: string, kind: string, label: string, your_answer: string|null, verdict: string}>  $mistakes
     * @param  array{earned: int, week: int|null, month: int|null, reason: string}|null  $rating
     */
    public function __construct(
        public int $total,
        public int $answered,
        public int $correctFirst,
        public int $typos,
        public int $hints,
        public ?int $mismatches,
        public int $durationMs,
        public string $finishReason,
        public bool $retryAvailable,
        public array $mistakes,
        public ?int $score = null,
        public ?int $bestScore = null,
        public ?bool $isRecord = null,
        public ?array $rating = null,
    ) {}

    /**
     * The `rating` block of a finished session from its `rating_*` columns (docs/44 §3.2): `earned` - the first-try right elements,
     * `week` / `month` - what each count got (null: the count was on v1), `reason` - credited | limit (the paid sessions of the day were
     * spent) | nothing (nothing earned) | unpaid (a retry, a session dropped before its end) | not_counted (defensive: earned, paid, yet
     * no count took it - the finish writes NULL columns while the points must not be shown, so it is not expected). Null when the session
     * was never settled or the points were not shown at its finish (`shadow`, `live` before the start).
     *
     * @return array{earned: int, week: int|null, month: int|null, reason: string}|null
     */
    public static function rating(?int $earned, ?int $week, ?int $month, bool $paid): ?array
    {
        if ($earned === null) {
            return null;
        }
        $reason = match (true) {
            ! $paid => 'unpaid',
            $earned === 0 => 'nothing',
            $week === null && $month === null => 'not_counted',
            ($week ?? 0) + ($month ?? 0) > 0 => 'credited',
            default => 'limit',
        };

        return ['earned' => $earned, 'week' => $week, 'month' => $month, 'reason' => $reason];
    }
}
