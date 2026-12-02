<?php

declare(strict_types=1);

namespace App\Domain\Practice\Contracts;

use App\Domain\Practice\DTO\PracticeScoreOutcome;
use App\Domain\Practice\DTO\ScoredSession;

/**
 * The rating points of a finished practice session (docs/44 §2.2, §3.2): the practice hands the session over through this contract
 * and never imports the scoring of Engagement; the binding lives in AppServiceProvider (the same wrapper as the word points, with the
 * follow-ups after the commit).
 *
 * {@see recordSession()} is called INSIDE the transaction that finishes the session, under `practice_sessions FOR UPDATE` and after
 * `practice_records` (the order of the locks: `practice_sessions → practice_records → learner_score_days`, docs/44 §3.3). With the points
 * off ({@see recordsPractice()} false) it runs no statement.
 */
interface SessionScoreRecorder
{
    /** Whether finished practice sessions are credited at all (the mode is not `off`, a version is configured, the switch is on). */
    public function recordsPractice(): bool;

    public function recordSession(ScoredSession $session): PracticeScoreOutcome;
}
