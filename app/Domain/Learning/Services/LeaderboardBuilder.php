<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Models\ExamAnswer;
use App\Models\ExamResult;
use App\Models\ExamSession;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates `exam_answers` → `exam_results` for a closed exam.
 *
 * Ranking rules:
 *   1. Higher total_score first.
 *   2. On tie — more correct answers wins.
 *   3. On further tie — lower total time spent wins.
 *   4. Remaining ties share the same rank (competition ranking: 1, 2, 2, 4).
 *
 * Idempotent: wipes any pre-existing results for the session and rebuilds, under a row lock on the session.
 */
#[Scoped]
final class LeaderboardBuilder
{
    public function __construct(private readonly LearningCache $cache) {}

    /**
     * @return Collection<int, ExamResult>
     */
    public function build(ExamSession $session): Collection
    {
        $results = DB::transaction(function () use ($session): Collection {
            // Serialize concurrent builds (close, result API, job) on the session row: the second
            // one waits, then rebuilds from the same answers — no interleaved delete/insert.
            ExamSession::query()->whereKey($session->id)->lockForUpdate()->first();

            ExamResult::query()->where('exam_session_id', $session->id)->delete();

            /** @var Collection<int, object{learner_id: int|string, total_score: int|string|null, correct_count: int|string|null, total_count: int|string, time_spent_ms: int|string|null}> $rows */
            $rows = ExamAnswer::query()
                ->where('exam_session_id', $session->id)
                ->whereNotNull('learner_id')
                ->selectRaw(
                    'learner_id,
                     SUM(score) AS total_score,
                     SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) AS correct_count,
                     COUNT(*) AS total_count,
                     SUM(time_spent_ms) AS time_spent_ms',
                )
                ->groupBy('learner_id')
                ->get();

            $sorted = $rows
                ->map(fn ($r): array => [
                    'learner_id' => (int) $r->learner_id,
                    'total_score' => (int) $r->total_score,
                    'correct_count' => (int) $r->correct_count,
                    'total_count' => (int) $r->total_count,
                    'time_spent_ms' => (int) $r->time_spent_ms,
                ])
                ->sortBy([
                    ['total_score', 'desc'],
                    ['correct_count', 'desc'],
                    ['time_spent_ms', 'asc'],
                ])
                ->values();

            return $this->assignRanks($session, $sorted);
        });

        $this->cache->forgetExam($session);

        return $results;
    }

    /**
     * @param  Collection<int, array{learner_id:int, total_score:int, correct_count:int, total_count:int, time_spent_ms:int}>  $rows
     * @return Collection<int, ExamResult>
     */
    private function assignRanks(ExamSession $session, Collection $rows): Collection
    {
        if ($rows->isEmpty()) {
            return collect();
        }

        $results = [];
        $lastKey = null;
        $lastRank = 0;
        $now = now();

        foreach ($rows as $index => $row) {
            $tieKey = "{$row['total_score']}|{$row['correct_count']}|{$row['time_spent_ms']}";
            if ($tieKey === $lastKey) {
                $rank = $lastRank;
            } else {
                $rank = $index + 1;
                $lastRank = $rank;
                $lastKey = $tieKey;
            }

            $results[] = [
                'exam_session_id' => $session->id,
                'learner_id' => $row['learner_id'],
                'total_score' => $row['total_score'],
                'correct_count' => $row['correct_count'],
                'total_count' => $row['total_count'],
                'rank' => $rank,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (count($results) === 1) {
            return collect([ExamResult::query()->create($results[0])]);
        }

        foreach (array_chunk($results, 500) as $batch) {
            ExamResult::query()->insert($batch);
        }

        return ExamResult::query()->where('exam_session_id', $session->id)->orderBy('rank')->orderBy('id')->get();
    }
}
