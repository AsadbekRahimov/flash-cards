<?php

declare(strict_types=1);

namespace App\Domain\Engagement\DTO;

use App\Domain\Engagement\Services\Scoring\ScoreTodayService;
use App\Domain\Learning\DTO\ScoreDayCount;
use Carbon\CarbonImmutable;

/**
 * "Today N of 100" (docs/32 §8.2, `GET /today.score_today` and `POST /finish.score_session.today`): the learner's rating day as it
 * stands - the weekly count (the one the screen shows) with its cap and slots, what is left of the cap, when the rating day ends
 * (midnight of the league zone), and the monthly count only when it differs from the weekly one (another category or sum). A count
 * still on the v1 rules has no limits; the whole block exists only while a count of the day is on v2 ({@see ScoreTodayService}).
 */
final readonly class ScoreToday
{
    public function __construct(
        public ScoreDayCount $week,
        public ScoreDayCount $month,
        public CarbonImmutable $dayEndsAt,
        /** @var array{week: int|null, month: int|null, all_time: int|null, counted_since: string|null}|null */
        public ?array $totals = null,
    ) {}

    /**
     * `points` / `cap` are the day as a whole (what counts for the rating) and its most - the words under their own cap and the practice
     * on top (docs/44 §4); `words`, `practice` and `new` / `review` say what it is made of; `totals` - the week, the month and all the time,
     * only on the screen "Today" (null elsewhere: the key is absent).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $week = $this->week->version >= 2 ? $this->week : $this->month;
        $month = $this->month;
        $differs = $week !== $month && $month->version >= 2
            && ($month->category !== $week->category || $month->points !== $week->points || $month->cap !== $week->cap);

        return [
            ...self::count($week),
            'day_ends_at' => $this->dayEndsAt->utc()->toIso8601String(),
            'month' => $differs ? self::count($month) : null,
            ...($this->totals === null ? [] : ['totals' => $this->totals]),
        ];
    }

    /** @return array<string, mixed> */
    private static function count(ScoreDayCount $count): array
    {
        $max = $count->dayMax();

        return [
            'points' => $count->points,
            'cap' => $max,
            'category' => $count->category->value,
            'words' => ['points' => $count->wordPoints(), 'cap' => $count->cap],
            'new' => [$count->newUsed, $count->newLimit],
            'review' => [$count->reviewUsed, $count->reviewLimit],
            'practice' => ['points' => $count->practicePoints, 'max' => $count->cap === null ? null : $count->practiceMax(), 'sessions' => [$count->practiceSessions, $count->practiceSessionsLimit]],
            'remaining' => $max === null ? null : max(0, $max - $count->points),
        ];
    }
}
