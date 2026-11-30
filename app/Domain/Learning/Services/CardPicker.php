<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Domain\Learning\DTO\CardPick;
use App\Domain\Learning\Enums\DoneReason;
use App\Domain\Learning\Enums\RepetitionState;
use App\Domain\Learning\Support\LadderPolicy;
use App\Domain\Learning\Support\LearningPolicy;
use App\Domain\Learning\Support\NewCardBudget;
use App\Domain\Learning\Support\RepetitionWithWord;
use App\Domain\Learning\Support\SprintLimits;
use App\Domain\Learning\Support\TrainingScope;
use App\Domain\Practice\Services\PracticeAvailabilityCache;
use App\Models\TrainingReview;
use App\Models\TrainingSession;
use App\Models\Word;
use App\Models\WordRepetition;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Picks the next card for a learner inside a TrainingScope (docs/06 §4).
 *
 * Strategy:
 *   1. A due repetition in scope (`next_review_at <= now()`), hard cards first,
 *      then earliest due. Covers review cards and (re)learning cards whose
 *      minute step has elapsed.
 *   2. Otherwise, a new word of the scope the learner has never seen — only if the
 *      NewCardBudget allows it. Insert initial WordRepetition row so subsequent
 *      `review` is idempotent. The learner row is locked for the duration, so two
 *      tabs of one learner are served different words and cannot jointly exceed
 *      the budget (docs/12 §5.3).
 *   3. Otherwise, learn-ahead: the earliest (re)learning card in scope whose step
 *      elapses within `policy->learnAheadMinutes`. It is served early and
 *      stamped with a one-time ticket (`served_ahead_at` + random
 *      `served_ahead_token`). The token travels to the client as
 *      `card.serve_token` and must come back in POST /review, so a replayed
 *      answer (same body, stale token) is rejected even when the engine has
 *      just re-served the same card in the same response. An outstanding
 *      ticket is reused, not reissued: two tabs fetching /next see the same
 *      token and only one of them can consume it.
 *   4. Otherwise, no card with a DoneReason: `new_quota_exhausted` when (and only
 *      when) step 2 was stopped by the budget while unseen words remain, else the
 *      scope's own reason (`lesson_complete` / `nothing_due`).
 *
 * The sprint of a daily session ({@see SprintLimits}, docs/06 §13.2) narrows the steps: once the round's cap of
 * day-based reviews is reached, step 1 serves only cards in minute steps (a `review` card waits for the next round);
 * once the round's new words are introduced, step 2 is skipped — and when any of the two held something back that is
 * there, the reason is `sprint_complete` with `canContinue`. The round's new-word count is projected under the
 * learner lock like the day's quota (`sprint_used`), so two tabs cannot jointly exceed it; the day's quota keeps
 * precedence: a Free learner whose day is spent gets `new_quota_exhausted`, not a round that would be empty.
 *
 * Words with `is_active = false` are never served (new, due or ahead).
 *
 * Steps 1 and 3 read the repetition and its word in ONE statement ({@see RepetitionWithWord}): the join carries the
 * scope (active words, the lesson), and the planner walks `word_repetitions_next_card_idx` exactly as it did for the
 * `whereHas` form (docs/06 §4.2; verified with EXPLAIN on the 200k-learner set).
 *
 * Step 2 of a daily scope with a course starts from the learner's frontier ({@see NewWordFrontier}): the lesson where
 * the full candidate query last found the first unseen word, cached per (learner, course, data version of the course).
 * The hint narrows the candidate query to that lesson - it does not replace it: the narrowed statement runs under the
 * same learner lock with the same quota subquery, and the database still decides that the word is unseen and active,
 * the course available and the quota not spent (docs/19 §3 rule 9; the cached thing is where to look, not what to
 * serve). An empty narrowed result - the lesson is finished, gone or someone else's, or every word in reach there is
 * held back by a confusable one (docs/06 §12.5) - falls back to the full query, whose finding is written back after the
 * commit: the lesson of its first candidate, served or held back. A cached "nothing left" skips the transaction altogether.
 *
 * `ahead` is true only for step 3: that is the only path that serves a card
 * with a live ticket (a card that later became due is served as due, `ahead`
 * false, even if a stale ticket is still stamped on its row).
 *
 * `kind` tells the client how to label the card:
 *   'new'      — never answered (state new)
 *   'learning' — inside minute-based (re)learning steps
 *   'due'      — graduated card scheduled in days
 */
#[Scoped]
final class CardPicker
{
    public function __construct(
        private readonly LearningPolicy $policy,
        private readonly NewWordFrontier $frontier,
        private readonly LadderPolicy $ladder,
        private readonly PracticeAvailabilityCache $practiceAvailability,
    ) {}

    /**
     * @param  SprintLimits|null  $sprint  the round's limits of a daily session with a sprint (docs/06 §13.2); null = none
     */
    public function pickNext(
        int $learnerId,
        TrainingScope $scope,
        ?NewCardBudget $budget = null,
        ?CarbonImmutable $now = null,
        ?SprintLimits $sprint = null,
    ): CardPick {
        $now ??= CarbonImmutable::now();
        $budget ??= NewCardBudget::unlimited();

        $dueQuery = RepetitionWithWord::query($learnerId, $scope)
            ->where('word_repetitions.next_review_at', '<=', $now);
        if ($sprint?->dueCapReached() === true) {
            // The round took its share of day-based reviews: only cards in minute steps are still served here.
            $dueQuery->where('word_repetitions.state', '<>', RepetitionState::Review->value);
        }

        /** @var WordRepetition|null $due */
        $due = $dueQuery
            ->orderByDesc('word_repetitions.is_hard')
            ->orderBy('word_repetitions.next_review_at')
            ->orderBy('word_repetitions.id')
            ->first();

        $word = $due === null ? null : RepetitionWithWord::hydrate($due);
        if ($due !== null && $word !== null) {
            return CardPick::card($due, $word, self::kindOf($due));
        }

        [$new, $quotaBlocked, $sprintBlocked, $sprintCapped, $newExhausted] = $this->pickNewInTransaction($learnerId, $scope, $budget, $now, $sprint);
        if ($new !== null) {
            return $new;
        }

        $ahead = $this->pickLearnAhead($learnerId, $scope, $now, $newExhausted);
        if ($ahead !== null) {
            return $ahead;
        }

        if ($sprint !== null) {
            // The round is over. Is there anything for another one? Looked at only now, once per session end.
            if ($sprintCapped) {
                $candidates = $scope->newWordCandidates($learnerId);
                if ($candidates !== null && $candidates->exists()) {
                    $remaining = $budget->remaining($learnerId, $now);
                    if ($remaining === null || $remaining > 0) {
                        $sprintBlocked = true;
                    } else {
                        $quotaBlocked = true;
                    }
                }
            }
            if ($sprintBlocked || ($sprint->dueCapReached() && $this->hasDueReview($learnerId, $scope, $now))) {
                return CardPick::done(DoneReason::SprintComplete, canContinue: true, newExhausted: $newExhausted);
            }
        }

        return CardPick::done($quotaBlocked ? DoneReason::NewQuotaExhausted : $scope->exhaustedReason(), newExhausted: $newExhausted);
    }

    /** A day-based (`review`) card of the scope is due now — what the next round would start with. */
    private function hasDueReview(int $learnerId, TrainingScope $scope, CarbonImmutable $now): bool
    {
        return RepetitionWithWord::query($learnerId, $scope)
            ->where('word_repetitions.state', RepetitionState::Review->value)
            ->where('word_repetitions.next_review_at', '<=', $now)
            ->exists();
    }

    /**
     * The round's new words so far: the rows born at or after the session started in a daily session (the session that
     * introduced a word is not stored; a closed daily session ended before this one started, and a lesson session marks
     * its words `lesson`). For the projection under the learner lock and for the counters of {@see stepCounts()}.
     *
     * @return Builder<WordRepetition>
     */
    private static function sprintNewQuery(int $learnerId, CarbonImmutable $startedAt): Builder
    {
        return WordRepetition::query()
            ->where('learner_id', $learnerId)
            ->where('created_at', '>=', $startedAt)
            ->where('introduced_mode', TrainingSession::MODE_DAILY_REVIEW);
    }

    /**
     * Serialised per learner: `SELECT ... FOR NO KEY UPDATE` on the learner row (PostgreSQL;
     * sqlite locks the whole database) orders concurrent tabs, so the second one sees
     * the row the first inserted and the budget it consumed before choosing a word.
     *
     * The frontier hint of a course scope is read BEFORE the transaction (no cache round trip under the learner lock;
     * its key carries the course's data version as it is now) and written back AFTER a committed transaction that ran
     * the full query (`DB::afterCommit`: also after the commit of a transaction that wraps the pick) - never from inside
     * it, and nothing when it threw or was rolled back. A failing cache leaves `$hint` null: the full
     * query, as before.
     *
     * @return array{0: CardPick|null, 1: bool, 2: bool, 3: bool, 4: bool} [pick, quotaBlocked, sprintBlocked (a word was there,
     *                                                                     the round's limit held it back), sprintCapped (the round's
     *                                                                     limit was reached before looking: unknown whether a word
     *                                                                     is there), newExhausted (looked: no unseen word is left)]
     */
    private function pickNewInTransaction(
        int $learnerId,
        TrainingScope $scope,
        NewCardBudget $budget,
        CarbonImmutable $now,
        ?SprintLimits $sprint = null,
    ): array {
        $candidates = $scope->newWordCandidates($learnerId);
        if ($candidates === null) {
            return [null, false, false, false, true];
        }

        if ($sprint !== null && $sprint->newRemaining() <= 0) {
            // The round's new words are out (counted before the pick): no lock, no statements; whether a word was there
            // is looked at only when the session turns out to be over.
            return [null, false, false, true, false];
        }

        $courseId = $scope->frontierCourseId();
        $hint = $courseId === null ? null : $this->frontier->read($learnerId, $courseId);
        if ($hint?->isExhausted() === true) {
            // The same answer the full query gave within the TTL and at this data version: no new word, whatever the
            // quota (`$new === null` below returns the same pair), so neither the lock nor the statements are needed.
            return [null, false, false, false, true];
        }

        /** @var ConnectionInterface $db */
        $db = DB::connection();

        // What the FULL query found, when it ran: the lesson of the word, or 0 for none. Null: it did not run (the
        // narrowed statement of the hint found the word), nothing to write back.
        $frontier = null;

        $result = $db->transaction(function () use ($learnerId, $scope, $candidates, $budget, $now, $hint, $sprint, &$frontier): array {
            // Serialises the learner's tabs. On PostgreSQL `FOR NO KEY UPDATE`, not `FOR UPDATE`: it
            // conflicts with itself but not with the `FOR KEY SHARE` that every FK insert referencing
            // learners (word_repetitions, training_reviews, ...) takes, so those never wait for us.
            $lock = DB::table('learners')->where('id', $learnerId);
            (DB::connection()->getDriverName() === 'pgsql' ? $lock->lock('for no key update') : $lock->lockForUpdate())->value('id');

            $usage = $budget->usageCount($learnerId, $now);
            if ($usage !== null) {
                $candidates->addSelect(['quota_used' => $usage]);
            }
            if ($sprint !== null) {
                // The round's own count, fresh under the same lock (docs/19 §3 rule 9), in the same statement.
                $candidates->addSelect(['sprint_used' => self::sprintNewQuery($learnerId, $sprint->startedAt)->toBase()->selectRaw('count(*)')]);
            }

            $new = null;
            $lesson = $hint?->lesson();
            if ($lesson !== null) {
                // Only a word that is NOT held back is taken from the hinted lesson: when everything in reach there waits
                // for a confusable word, the full walk below decides, exactly as it would without a hint.
                [, $new] = $this->firstUnblocked($learnerId, $scope, $scope->narrowCandidatesToLesson($candidates, $lesson), $now);
            }

            if ($new === null) {
                // No hint, or the hinted lesson has nothing to serve to this learner (finished, deactivated, moved,
                // deleted, held back - or the hint was stale): the full walk, as before, and its finding is the next
                // hint. The hint is the lesson of the FIRST candidate of the study order, not of the served one: a word
                // held back by a confusable is still unseen, and a hint past its lesson would hide it.
                [$first, $free] = $this->firstUnblocked($learnerId, $scope, $candidates, $now);
                $new = $free ?? $first;
                $frontier = $first === null ? NewWordFrontier::NONE_LEFT : (int) $first->lesson_id;
            }

            if ($new === null) {
                // The full walk ran and found nothing (a narrowed walk alone never gets here): the scope is spent.
                return [null, false, false, false, true];
            }

            // The decision, under the lock and never from memory (docs/19 §3 rule 9).
            $remaining = $budget->check($learnerId, $now, $usage === null ? null : (int) $new->getAttribute('quota_used'));
            if ($remaining !== null && $remaining <= 0) {
                return [null, true, false, false, false];
            }
            if ($sprint !== null && $sprint->newLimit !== null && $sprint->newLimit - (int) $new->getAttribute('sprint_used') <= 0) {
                return [null, false, true, false, false];
            }

            /** @var WordRepetition $rep */
            $rep = WordRepetition::query()->create([
                'learner_id' => $learnerId,
                'word_id' => $new->id,
                'repetitions' => 0,
                'interval_days' => 0,
                'easiness_factor' => SpacedRepetitionEngine::DEFAULT_EF,
                'next_review_at' => $now,
                'is_hard' => false,
                // Who introduced the word: a group lesson's words stay outside the Free quota (docs/12 §5.3).
                'introduced_mode' => $scope->sessionMode,
                'state' => RepetitionState::New,
                'learning_step' => 0,
                'lapses' => 0,
                'meta' => [],
            ]);
            $budget->spend();
            // The practice hub counts its material from the learner's rows: a new row moves the learner to a new key. After the
            // commit (nothing of Redis under the learner lock); a rolled-back pick bumps nothing.
            DB::afterCommit(fn () => $this->practiceAvailability->bump($learnerId));

            return [CardPick::card($rep, $new, 'new'), false, false, false, false];
        });

        if ($hint !== null && $frontier !== null) {
            // A word found but held back by the quota names the right lesson too. Written once everything is committed:
            // at once here (nobody wraps the pick today), and after the commit of a caller's transaction should one ever
            // wrap it - a hint taken from rows that are then rolled back would hide the words they covered.
            DB::afterCommit(fn () => $this->frontier->write($hint, $frontier));
        }

        /** @var array{0: CardPick|null, 1: bool, 2: bool, 3: bool, 4: bool} $result */
        return $result;
    }

    /**
     * The first candidate that is not held back by a confusable word (docs/06 §12.5): a word whose `meta.confusable_with`
     * names a word introduced to the learner within `confusables.window_hours`, or that is named by such a word, waits —
     * the next candidate of the study order goes first (the lesson order is kept otherwise; the word comes the next day or
     * at the end of the portion). The look-ahead is `confusables.lookahead` rows of the SAME statement that used to fetch
     * one; the recent words are read only when a candidate carries a mark, so a course without marks costs nothing more.
     * When every candidate in reach is held back, the caller serves the first one anyway: a confusable pair is worse than
     * nothing only for the same day, not for the lesson. Group lessons follow the teacher's lesson as it is.
     *
     * Both words are returned because they answer different questions: the first candidate of the study order is where
     * the learner's unseen words begin (the frontier hint, {@see NewWordFrontier}), the free one is what to serve.
     *
     * @param  Builder<Word>  $candidates
     * @return array{0: Word|null, 1: Word|null} [the first candidate, the first candidate that is not held back]
     */
    private function firstUnblocked(int $learnerId, TrainingScope $scope, Builder $candidates, CarbonImmutable $now): array
    {
        if (! $this->ladder->confusablesEnabled || $scope->isGroupLesson()) {
            /** @var Word|null $first */
            $first = $candidates->first();

            return [$first, $first];
        }

        /** @var list<Word> $rows */
        $rows = $candidates->limit($this->ladder->confusablesLookahead)->get()->all();
        if ($rows === []) {
            return [null, null];
        }

        $marked = false;
        foreach ($rows as $row) {
            if ($row->confusableWith() !== []) {
                $marked = true;
                break;
            }
        }
        if (! $marked) {
            return [$rows[0], $rows[0]];
        }

        // The words introduced lately, with their own marks (the pair may be marked on either side).
        $recent = [];
        $recentMarks = [];
        $rowsRecent = DB::table('word_repetitions')
            ->join('words', 'words.id', '=', 'word_repetitions.word_id')
            ->where('word_repetitions.learner_id', $learnerId)
            ->where('word_repetitions.created_at', '>=', $now->subHours($this->ladder->confusablesWindowHours))
            ->get(['words.word', 'words.meta']);
        foreach ($rowsRecent as $r) {
            $text = mb_strtolower(trim((string) $r->word));
            $recent[$text] = true;
            $meta = is_string($r->meta) ? json_decode($r->meta, true) : $r->meta;
            foreach (is_array($meta) && is_array($meta['confusable_with'] ?? null) ? $meta['confusable_with'] : [] as $other) {
                if (is_string($other)) {
                    $recentMarks[mb_strtolower(trim($other))] = true;
                }
            }
        }

        foreach ($rows as $row) {
            $text = mb_strtolower(trim($row->word));
            if (isset($recentMarks[$text])) {
                continue;
            }
            $blocked = false;
            foreach ($row->confusableWith() as $other) {
                if (isset($recent[$other])) {
                    $blocked = true;
                    break;
                }
            }
            if (! $blocked) {
                return [$rows[0], $row];
            }
        }

        return [$rows[0], null];
    }

    /**
     * Serve the nearest (re)learning card before its step elapsed, so the
     * session does not end with cards hanging for a few minutes.
     *
     * @param  bool  $newExhausted  what the new-word step found out before this one ({@see CardPick::$newExhausted})
     */
    private function pickLearnAhead(int $learnerId, TrainingScope $scope, CarbonImmutable $now, bool $newExhausted = false): ?CardPick
    {
        if ($this->policy->learnAheadMinutes <= 0) {
            return null;
        }

        /** @var WordRepetition|null $ahead */
        $ahead = RepetitionWithWord::query($learnerId, $scope)
            ->whereIn('word_repetitions.state', [RepetitionState::Learning->value, RepetitionState::Relearning->value])
            ->where('word_repetitions.next_review_at', '<=', $now->addMinutes($this->policy->learnAheadMinutes))
            ->orderBy('word_repetitions.next_review_at')
            ->orderBy('word_repetitions.id')
            ->first();

        $word = $ahead === null ? null : RepetitionWithWord::hydrate($ahead);
        if ($ahead === null || $word === null) {
            return null;
        }

        $this->issueTicket($ahead, $now);

        return CardPick::card($ahead, $word, 'learning', ahead: true, newExhausted: $newExhausted);
    }

    /**
     * Stamp the learn-ahead ticket. If one is already outstanding (the card
     * was served ahead and not answered yet) it is kept, so concurrent fetches
     * share a single ticket; otherwise a fresh random token is issued with a
     * conditional UPDATE, and on a lost race the winner's token is reloaded.
     */
    private function issueTicket(WordRepetition $rep, CarbonImmutable $now): void
    {
        if ($rep->served_ahead_token !== null) {
            return;
        }

        $token = self::newToken();

        $updated = WordRepetition::query()
            ->whereKey($rep->id)
            ->whereNull('served_ahead_token')
            ->update([
                'served_ahead_at' => $now,
                'served_ahead_token' => $token,
            ]);

        if ($updated === 0) {
            // Lost the race with another request: adopt its ticket (may be null
            // again if an answer consumed it meanwhile — then this client's
            // answer is rejected with 409 and it refetches /next).
            $rep->refresh();

            return;
        }

        $rep->served_ahead_at = $now;
        $rep->served_ahead_token = $token;
        $rep->syncOriginal();
    }

    public static function newToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * @return 'due'|'new'|'learning'
     */
    public static function kindOf(WordRepetition $rep): string
    {
        return match ($rep->state) {
            RepetitionState::New => 'new',
            RepetitionState::Review => 'due',
            RepetitionState::Learning, RepetitionState::Relearning => 'learning',
        };
    }

    /**
     * Lesson progress: graduated (answered at least once successfully) active words
     * of the lesson vs. all its active words.
     *
     * @param  int|null  $totalWords  pre-computed active word count (LearningCache::lessonWordCount)
     * @return array{done:int, total:int}
     */
    public function progress(int $learnerId, int $lessonId, ?int $totalWords = null): array
    {
        $total = $totalWords ?? Word::query()
            ->where('lesson_id', $lessonId)
            ->where('is_active', true)
            ->count();

        return ['done' => $this->stepCounts($learnerId, null, $lessonId)['done'] ?? 0, 'total' => $total];
    }

    /**
     * What every step of a session counts, in ONE statement: the grades given in the session (the per-session cap,
     * `twa.training.max_cards_per_session`) and, for a lesson scope, the graduated active words of the lesson
     * (`progress.done`). Scalar subqueries, no FROM — one round trip instead of several.
     *
     * A daily session with a sprint (docs/06 §13.2) adds the round's counters to the same statement:
     *   `due_done` — day-based reviews graded in the session (`interval_before_days > 0`: the card was `review`);
     *   `new_done` — words the round introduced ({@see sprintNewQuery()});
     *   `pending`  — grades the learner's cards in minute steps still need (a `new` row the full learning steps, a
     *                learning / relearning row the steps left), what the round still owes; a withdrawn word
     *                (`words.is_active = false`) owes nothing — it is never served. Served by the partial index
     *                `word_repetitions_in_steps_idx` (the few rows in minute steps, not every row of the learner);
     *   `due_left` — due `review` cards of the scope, counted up to `due_cap` + 1: the round's remainder is `min(due_left,
     *                cap - due_done)`, and `due_left + due_done > due_cap` is the review debt that holds new words back.
     *
     * The round of hard words (docs/06 §14) adds `hard_won` to the same statement: the words of the session whose LAST grade in it
     * was a pass (`quality >= 3`) - the "N of 10" of its progress. At most a few dozen rows of the session, by the index
     * `(training_session_id, learner_id)`.
     *
     * @param  int|null  $sessionId  null: the session count is not needed (`reviews` = 0)
     * @param  int|null  $lessonId  null: a daily scope, `done` is null
     * @param  array{started_at: CarbonImmutable, due_cap: int|null, now: CarbonImmutable}|null  $sprint  the round to count for;
     *                                                                                                    `due_cap` = reviews a round takes, null = all
     * @param  bool  $hardWon  count `hard_won` (needs `$sessionId`)
     * @return array{reviews:int, done:int|null, due_done:int, new_done:int, pending:int, due_left:int, hard_won:int}
     */
    public function stepCounts(int $learnerId, ?int $sessionId, ?int $lessonId, ?array $sprint = null, bool $hardWon = false): array
    {
        $query = DB::query();

        if ($sessionId !== null) {
            $query->selectSub(
                TrainingReview::query()
                    ->selectRaw('count(*)')
                    ->where('training_session_id', $sessionId)
                    ->where('learner_id', $learnerId)
                    ->toBase(),
                'reviews',
            );
        }

        if ($sprint !== null && $sessionId !== null) {
            $query->selectSub(
                TrainingReview::query()
                    ->selectRaw('count(*)')
                    ->where('training_session_id', $sessionId)
                    ->where('learner_id', $learnerId)
                    ->where('interval_before_days', '>', 0)
                    ->toBase(),
                'due_done',
            );
            $query->selectSub(self::sprintNewQuery($learnerId, $sprint['started_at'])->toBase()->selectRaw('count(*)'), 'new_done');

            $learningSteps = count($this->policy->learningStepsMinutes);
            $relearningSteps = count($this->policy->relearningStepsMinutes);
            // The `state IN (...)` list is written out as the predicate of `word_repetitions_in_steps_idx` is, so the planner
            // can prove the partial index applies; the inactive words are an anti-join on `words_inactive_idx` (docs/03 §2.7).
            $query->selectSub(
                DB::table('word_repetitions')
                    ->selectRaw(
                        'coalesce(sum(case when "word_repetitions"."state" = ? then ? when "word_repetitions"."state" = ? then ? - "word_repetitions"."learning_step" else ? - "word_repetitions"."learning_step" end), 0)',
                        [RepetitionState::New->value, $learningSteps, RepetitionState::Learning->value, $learningSteps, $relearningSteps],
                    )
                    ->where('word_repetitions.learner_id', $learnerId)
                    ->whereIn('word_repetitions.state', [RepetitionState::New->value, RepetitionState::Learning->value, RepetitionState::Relearning->value])
                    ->whereNotExists(fn (QueryBuilder $inactive) => $inactive
                        ->from('words')
                        ->whereColumn('words.id', 'word_repetitions.word_id')
                        ->where('words.is_active', false)),
                'pending',
            );

            $window = DB::table('word_repetitions')
                ->selectRaw('1')
                ->join('words', 'words.id', '=', 'word_repetitions.word_id')
                ->where('word_repetitions.learner_id', $learnerId)
                ->where('word_repetitions.state', RepetitionState::Review->value)
                ->where('word_repetitions.next_review_at', '<=', $sprint['now'])
                ->where('words.is_active', true);
            if ($sprint['due_cap'] !== null) {
                $window->limit($sprint['due_cap'] + 1);
            }
            $query->selectSub(DB::query()->selectRaw('count(*)')->fromSub($window, 'due_window'), 'due_left');
        }

        if ($hardWon && $sessionId !== null) {
            $query->selectSub(
                DB::table('training_reviews as r')
                    ->selectRaw('count(*)')
                    ->where('r.training_session_id', $sessionId)
                    ->where('r.learner_id', $learnerId)
                    ->where('r.quality', '>=', 3)
                    ->where('r.id', '=', DB::table('training_reviews as r2')
                        ->selectRaw('max(r2.id)')
                        ->whereColumn('r2.training_session_id', 'r.training_session_id')
                        ->whereColumn('r2.word_id', 'r.word_id')),
                'hard_won',
            );
        }

        if ($lessonId !== null) {
            $query->selectSub(
                WordRepetition::query()
                    ->selectRaw('count(*)')
                    ->join('words', function ($join) use ($lessonId): void {
                        $join->on('words.id', '=', 'word_repetitions.word_id')
                            ->where('words.is_active', true)
                            ->where('words.lesson_id', $lessonId);
                    })
                    ->where('word_repetitions.learner_id', $learnerId)
                    ->where('word_repetitions.repetitions', '>=', 1)
                    ->toBase(),
                'done',
            );
        }

        if ($sessionId === null && $lessonId === null) {
            return ['reviews' => 0, 'done' => null, 'due_done' => 0, 'new_done' => 0, 'pending' => 0, 'due_left' => 0, 'hard_won' => 0];
        }

        /** @var object{reviews?: int|string, done?: int|string, due_done?: int|string, new_done?: int|string, pending?: int|string|null, due_left?: int|string, hard_won?: int|string}|null $row */
        $row = $query->first();

        return [
            'reviews' => (int) ($row->reviews ?? 0),
            'done' => $lessonId === null ? null : (int) ($row->done ?? 0),
            'due_done' => (int) ($row->due_done ?? 0),
            'new_done' => (int) ($row->new_done ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'due_left' => (int) ($row->due_left ?? 0),
            'hard_won' => (int) ($row->hard_won ?? 0),
        ];
    }
}
