<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Services\Scoring;

use App\Domain\Billing\Enums\Plan;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Learners\Support\StoredDate;
use App\Models\LearnerScoreDay;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use LogicException;

/**
 * The day row of a rating day, locked (docs/32 §3.4, docs/44 §3.2) - the one piece the word points ({@see WordScoreService}) and the
 * practice points ({@see PracticeScoreService}) share. The row is created on the first credit of the day with the category and the
 * version of its week and month, fixed here when they are not yet ({@see ScorePeriodService::fixDay()}; the plan is asked only then). A
 * row inserted by this call is locked by its insert and known whole - it is not read back; one a parallel answer inserted first is read
 * again under the lock. Always after the caller's own locks and after `learner_lexemes` (docs/32 §3.7).
 */
#[Scoped]
final class ScoreDayLocker
{
    public function __construct(
        private readonly ScoreRules $rules,
        private readonly ScorePeriodService $periods,
    ) {}

    /**
     * @param  Plan|(Closure(): Plan)  $plan  the learner's plan now, for the category of a period not fixed yet
     * @return array{0: LearnerScoreDay, 1: bool, 2: bool} the row, whether this call fixed the week, whether it created the row
     */
    public function lockOrCreate(int $learnerId, string $day, Plan|Closure $plan, CarbonImmutable $now): array
    {
        $row = $this->locked($learnerId, $day);
        if ($row !== null) {
            return [$row, false, false];
        }

        $plan = $plan instanceof Closure ? $plan() : $plan;
        $fixed = $this->periods->fixDay($learnerId, CarbonImmutable::parse($day, $this->rules->timezone()), ScoreCategory::fromPlan($plan), $now);
        $stamp = (string) (new LearnerScoreDay)->fromDateTime($now->setTimezone('UTC'));

        $attributes = [
            'learner_id' => $learnerId,
            'rating_day' => StoredDate::of($day),
            'week_starts_on' => StoredDate::of($fixed['week']->startsOn),
            'week_category' => $fixed['week']->category->value,
            'week_version' => $fixed['week']->rulesVersion,
            'month_starts_on' => StoredDate::of($fixed['month']->startsOn),
            'month_category' => $fixed['month']->category->value,
            'month_version' => $fixed['month']->rulesVersion,
            'raw_points' => 0, 'new_count' => 0, 'review_count' => 0, 'long_count' => 0, 'practice_count' => 0, 'practice_raw' => 0,
            'week_points' => 0, 'week_new' => 0, 'week_review' => 0, 'week_long' => 0, 'week_capped_at' => null, 'week_practice_sessions' => 0, 'week_practice' => 0,
            'month_points' => 0, 'month_new' => 0, 'month_review' => 0, 'month_long' => 0, 'month_capped_at' => null, 'month_practice_sessions' => 0, 'month_practice' => 0,
            'revision' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ];

        if (LearnerScoreDay::query()->insertOrIgnore($attributes) > 0) {
            return [(new LearnerScoreDay)->newFromBuilder($attributes), $fixed['week']->created, true];
        }

        $row = $this->locked($learnerId, $day)
            ?? throw new LogicException("learner_score_days: no row of learner {$learnerId} on {$day} after the insert.");

        return [$row, $fixed['week']->created, false];
    }

    private function locked(int $learnerId, string $day): ?LearnerScoreDay
    {
        /** @var LearnerScoreDay|null $row */
        $row = LearnerScoreDay::query()
            ->where('learner_id', $learnerId)
            ->where('rating_day', StoredDate::of($day))
            ->lockForUpdate()
            ->first();

        return $row;
    }
}
