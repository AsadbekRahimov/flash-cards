<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Services\Scoring;

use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScoreKind;
use App\Domain\Engagement\Enums\ScorePeriod;
use App\Domain\Engagement\Enums\ScoreSource;
use App\Domain\Engagement\Enums\ScoringMode;
use App\Domain\Engagement\Support\ScoreCount;
use App\Domain\Learners\Support\StoredDate;
use App\Domain\Learning\DTO\ScoreDayCount;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\DTO\PracticeScoreOutcome;
use App\Domain\Practice\DTO\ScoredSession;
use App\Domain\Practice\Enums\PracticeScoreReason;
use App\Models\LearnerScoreDay;
use App\Models\ScoreCredit;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The rating points of one finished practice session (docs/44 §2.2, §3.2; task T3): 1 a first-try right element, at most
 * `practice_per_session` a session, the first `practice_sessions` sessions of the rating day that earned anything - ON TOP of the day
 * cap of the word points (owner's decision О2). One credit per session, written once, inside the transaction that finishes the session:
 *
 *   1. off / the practice switched off / a session the rules do not pay (a retry, dropped before its end) / nothing earned → nothing, not
 *      a statement (the practice has its own limits: no lexeme, no attempt of the day to spend);
 *   2. the day row `learner_score_days` FOR UPDATE ({@see ScoreDayLocker}: the first credit of the day fixes the week and the month and
 *      creates the row) - the row serialises the credits of one learner, so the paid sessions of a day can not be overrun by a race;
 *   3. the two counts from the locked values through the pure {@see ScoreCount::add()} with the session's `earned` as the raw points: a
 *      slot of the paid sessions while the category's limit holds (a count still on version 1 gets nothing);
 *   4. the journal row `score_credits` (`source = practice`, `source_id` = the session, `kind = practice`, no lexeme and no word,
 *      `raw_points` = earned; INSERT … ON CONFLICT DO NOTHING - the partial unique index on the practice `source_id` is the database's
 *      guarantee behind the lock of the session: 0 rows = the session has its credit, the day is left alone), then the day row.
 *
 * Locks: the caller holds `practice_sessions` (and `practice_records` of a timed game) before; here only `learner_score_periods` →
 * `learner_score_days` - the tail of the order of every crediting transaction (docs/44 §3.3), nothing of the practice is ever taken
 * after the day. Nothing of the league inside the transaction: the outcome says `firstCreditOfDay`, the hooks seat the learner after the
 * commit.
 *
 * Statements (PracticeScoreServiceTest, PracticeScoreSessionTest): off / unpaid / nothing earned - 0; a credit on a day that has its row - 3 (day FOR UPDATE, INSERT
 * credit, UPDATE day); the first credit of the rating day +2 (the periods read, INSERT day), +2 more for the first of a week / month.
 */
#[Scoped]
final class PracticeScoreService implements SessionScoreRecorder
{
    public function __construct(
        private readonly ScoreRules $rules,
        private readonly ScoreDayLocker $days,
    ) {}

    public function recordsPractice(): bool
    {
        return $this->rules->records() && $this->rules->versions() !== [] && $this->rules->practiceEnabled();
    }

    public function recordSession(ScoredSession $session): PracticeScoreOutcome
    {
        if (! $this->recordsPractice()) {
            return PracticeScoreOutcome::skipped(PracticeScoreReason::Off, $session->earned);
        }
        $visible = $this->visibleOn($session->now);
        if (! $session->eligible) {
            return PracticeScoreOutcome::skipped(PracticeScoreReason::Unpaid, $session->earned, $visible);
        }
        if ($session->earned <= 0) {
            return PracticeScoreOutcome::skipped(PracticeScoreReason::Nothing, 0, $visible);
        }
        if (DB::transactionLevel() === 0) {
            throw new LogicException('The practice points are recorded inside the transaction that finishes the session.');
        }

        $now = $session->now->setTimezone('UTC');
        $day = $this->rules->ratingDay($now)->toDateString();
        $stamp = (string) (new LearnerScoreDay)->fromDateTime($now);

        [$row, $firstOfWeek, $firstOfDay] = $this->days->lockOrCreate($session->learnerId, $day, $session->plan(...), $now);

        $added = [];
        $counts = [];
        $anyV2 = false;
        $dayChanges = [
            'practice_count' => (int) $row->practice_count + 1,
            'practice_raw' => (int) $row->practice_raw + $session->earned,
            'updated_at' => $stamp,
        ];
        foreach ([ScorePeriod::Week, ScorePeriod::Month] as $period) {
            $prefix = $period->value;
            $version = (int) $row->getAttribute("{$prefix}_version");
            $category = self::category($row->getAttribute("{$prefix}_category"));
            $rules = $version >= 2 ? $this->rules->version($version) : null;
            $before = ScoreCount::fromDayRow($row, $prefix);
            $added[$prefix] = 0;

            if ($rules === null) {
                $counts[$prefix] = new ScoreDayCount($category, $version, $before->points, null, $before->new, null, $before->review, null, $before->practice, $before->practiceSessions);

                continue;
            }

            $anyV2 = true;
            $limits = $rules->limitsFor($category);
            [$added[$prefix], $after] = $before->add(ScoreKind::Practice, $rules, $category, $stamp, $session->earned);
            if ($after !== $before) {
                $dayChanges["{$prefix}_points"] = $after->points;
                $dayChanges["{$prefix}_practice"] = $after->practice;
                $dayChanges["{$prefix}_practice_sessions"] = $after->practiceSessions;
            }

            $counts[$prefix] = new ScoreDayCount(
                $category, $version, $after->points, $limits->dayCap, $after->new, $limits->new, $after->review, $limits->review,
                $after->practice, $after->practiceSessions, $limits->practiceSessions, $limits->practicePerSession,
            );
        }

        $journaled = ScoreCredit::query()->insertOrIgnore([
            'learner_id' => $session->learnerId,
            'rating_day' => StoredDate::of($day),
            'lexeme_id' => null,
            'word_id' => null,
            'source' => ScoreSource::Practice->value,
            'source_id' => $session->sessionId,
            'kind' => ScoreKind::Practice->value,
            'raw_points' => $session->earned,
            'week_points' => $added['week'],
            'month_points' => $added['month'],
            'created_at' => $stamp,
        ]) > 0;

        if (! $journaled) {
            // The session has its credit already: the lock of the session makes it impossible, the unique index is the last line.
            return PracticeScoreOutcome::skipped(PracticeScoreReason::Already, $session->earned, $visible);
        }

        LearnerScoreDay::query()
            ->where('learner_id', $session->learnerId)
            ->where('rating_day', StoredDate::of($day))
            ->update($dayChanges);

        $cut = $anyV2 && $added['week'] === 0 && $added['month'] === 0;

        return new PracticeScoreOutcome(
            reason: $cut ? PracticeScoreReason::Limit : PracticeScoreReason::Credited,
            earned: $session->earned,
            weekAdded: $added['week'],
            monthAdded: $added['month'],
            week: $counts['week'],
            month: $counts['month'],
            visible: $anyV2 && $this->rules->mode() === ScoringMode::Live,
            firstCreditOfWeek: $firstOfWeek,
            firstCreditOfDay: $firstOfDay,
        );
    }

    private static function category(mixed $value): ScoreCategory
    {
        return $value instanceof ScoreCategory ? $value : ScoreCategory::from((string) $value);
    }

    /** Whether a block of this moment may be shown: `live` and the week or the month of the moment counts by a version >= 2. */
    private function visibleOn(CarbonImmutable $now): bool
    {
        if ($this->rules->mode() !== ScoringMode::Live) {
            return false;
        }

        $day = $this->rules->ratingDay($now);

        return $this->rules->versionFor($this->rules->periodStart(ScorePeriod::Week, $day)) >= 2
            || $this->rules->versionFor($this->rules->periodStart(ScorePeriod::Month, $day)) >= 2;
    }
}
