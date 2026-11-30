<?php

declare(strict_types=1);

namespace App\Domain\Practice\DTO;

use App\Domain\Billing\Enums\Plan;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\Enums\PracticeMode;
use Carbon\CarbonImmutable;
use Closure;

/**
 * One finished practice session handed to the rating points ({@see SessionScoreRecorder}, docs/44 §3.2), built by the practice inside
 * the transaction that finishes the session (under `practice_sessions FOR UPDATE`).
 *
 *   earned    — the first-try right elements of the session (tasks, words of a dictation, pairs; a typo counts): what the session is
 *               worth before the limits of the day;
 *   eligible  — the session is paid by the rules: played to its end (`completed` / `time_over`) and not a retry of the mistakes;
 *   plan      — the learner's plan, lazily: only the first credit of a rating day fixes the category of a period.
 */
final class ScoredSession
{
    private ?Plan $resolvedPlan = null;

    /** @param  Plan|(Closure(): Plan)  $plan */
    public function __construct(
        public readonly int $learnerId,
        public readonly int $sessionId,
        public readonly PracticeMode $mode,
        public readonly int $earned,
        public readonly bool $eligible,
        private readonly Plan|Closure $plan,
        public readonly CarbonImmutable $now,
    ) {}

    public function plan(): Plan
    {
        return $this->resolvedPlan ??= $this->plan instanceof Closure ? ($this->plan)() : $this->plan;
    }
}
