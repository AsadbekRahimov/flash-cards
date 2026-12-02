<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Services\Scoring;

use App\Domain\Analytics\Enums\ProductEventName;
use App\Domain\Analytics\Services\ProductEventRecorder;
use App\Domain\Engagement\Services\AchievementService;
use App\Domain\Engagement\Services\LeagueService;
use App\Domain\Learning\Contracts\AnswerScoreRecorder;
use App\Domain\Learning\DTO\ScoredAnswer;
use App\Domain\Learning\DTO\ScoreDayCount;
use App\Domain\Learning\DTO\WordScoreOutcome;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\DTO\PracticeScoreOutcome;
use App\Domain\Practice\DTO\ScoredSession;
use App\Models\Learner;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The contract of the word points as the training, the review of the lesson and the game get it (docs/32 §3.1, §4 "after commit"), and
 * of the practice points as the finish of a session gets it (docs/44 §3.2): {@see WordScoreService} / {@see PracticeScoreService} decide
 * and write inside the transaction; this wrapper only reads the outcome and hooks the follow-ups after the commit - one place for every
 * caller, no statement of its own inside the transaction:
 *
 *   - `firstCreditOfDay` of a week on v2 → the learner is seated in a group of the week's category ({@see LeagueService::place()},
 *     S8, docs/32 §5.1): every first credit of a rating day, so a learner whose hook failed, who opted back in or was unblocked is
 *     seated the next day, as in v1; once seated it costs the read of the learner, of the week and of the membership;
 *   - `newLongLexeme` → the achievement `long_recall_25` is looked at (§8.4, task S14; {@see AchievementService::onLongRecall});
 *   - a count of the rating day reached its cap with this answer → the product event `score.day_capped` (task S16), once per
 *     learner, day and count: the cap is crossed by exactly one answer (the counts only grow within a day).
 *
 * Nothing happens with the points off (the outcome carries neither). A failure of a hook is only reported: the answer is committed.
 */
#[Scoped]
final class WordScoreHooks implements AnswerScoreRecorder, SessionScoreRecorder
{
    public function __construct(
        private readonly WordScoreService $scores,
        private readonly PracticeScoreService $practice,
        private readonly ScoreRules $rules,
        private readonly AchievementService $achievements,
        private readonly ProductEventRecorder $events,
        private readonly LeagueService $leagues,
    ) {}

    public function records(): bool
    {
        return $this->scores->records();
    }

    public function recordsGame(): bool
    {
        return $this->scores->recordsGame();
    }

    public function recordsPractice(): bool
    {
        return $this->practice->recordsPractice();
    }

    /** A finished practice session (docs/44 §3.2): the same seat in the week after the commit as for a word; nothing else to follow up. */
    public function recordSession(ScoredSession $session): PracticeScoreOutcome
    {
        $outcome = $this->practice->recordSession($session);
        if ($outcome->firstCreditOfDay && $outcome->week !== null) {
            $this->seat($session->learnerId, $session->now, $outcome->week);
        }

        return $outcome;
    }

    public function record(ScoredAnswer $answer): WordScoreOutcome
    {
        $outcome = $this->scores->record($answer);

        if ($outcome->firstCreditOfDay && $outcome->week !== null) {
            $this->seat($answer->learnerId, $answer->now, $outcome->week);
        }

        if ($outcome->newLongLexeme) {
            DB::afterCommit(function () use ($answer): void {
                try {
                    $this->achievements->onLongRecall($answer->learnerId, $answer->now);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        $capped = array_filter([
            'week' => self::justCapped($outcome->week, $outcome->weekAdded),
            'month' => self::justCapped($outcome->month, $outcome->monthAdded),
        ]);
        if ($capped !== []) {
            $day = $this->rules->ratingDay($answer->now)->toDateString();
            DB::afterCommit(function () use ($answer, $capped, $day): void {
                try {
                    $learner = Learner::query()->find($answer->learnerId);
                    foreach ($capped as $count => $row) {
                        $this->events->record(ProductEventName::ScoreDayCapped, [
                            'count' => $count, 'rating_day' => $day, 'category' => $row->category->value, 'cap' => $row->cap,
                        ], learner: $learner);
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        return $outcome;
    }

    /** The first credit of a rating day of a week on v2 seats the learner in a group of the week's category after the commit (S8). */
    private function seat(int $learnerId, CarbonImmutable $now, ScoreDayCount $week): void
    {
        if ($week->version < 2 || ! $this->leagues->enabled()) {
            return;
        }
        $category = $week->category;
        DB::afterCommit(function () use ($learnerId, $now, $category): void {
            try {
                /** @var Learner|null $learner */
                $learner = Learner::query()->find($learnerId);
                if ($learner !== null) {
                    $this->leagues->place($learner, $now, $category);
                }
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /** The count after the answer when exactly this answer took it to its cap (a v2 count: the v1 one has no cap); null otherwise. */
    private static function justCapped(?ScoreDayCount $count, int $added): ?ScoreDayCount
    {
        if ($count === null || $count->cap === null || $added <= 0) {
            return null;
        }

        // The cap bounds the word points; the practice of the day sits on top of it (docs/44 §2.2).
        return $count->wordPoints() >= $count->cap && $count->wordPoints() - $added < $count->cap ? $count : null;
    }
}
