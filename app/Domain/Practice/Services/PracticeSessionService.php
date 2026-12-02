<?php

declare(strict_types=1);

namespace App\Domain\Practice\Services;

use App\Domain\Analytics\Enums\ProductEventName;
use App\Domain\Analytics\Services\ProductEventRecorder;
use App\Domain\Billing\Enums\Plan;
use App\Domain\Billing\Services\EntitlementResolver;
use App\Domain\Localization\Services\LocaleResolver;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Practice\DTO\AnswerOutcome;
use App\Domain\Practice\DTO\ElementState;
use App\Domain\Practice\DTO\LocaleSet;
use App\Domain\Practice\DTO\MaterialScope;
use App\Domain\Practice\DTO\RetryMaterial;
use App\Domain\Practice\DTO\ScoredSession;
use App\Domain\Practice\DTO\SessionView;
use App\Domain\Practice\DTO\Snapshot;
use App\Domain\Practice\DTO\SnapshotElement;
use App\Domain\Practice\DTO\SummaryView;
use App\Domain\Practice\Enums\FinishReason;
use App\Domain\Practice\Enums\PracticeMode;
use App\Domain\Practice\Enums\PracticeScoreReason;
use App\Domain\Practice\Enums\SessionStatus;
use App\Domain\Practice\Enums\Verdict;
use App\Domain\Practice\Exceptions\PracticeException;
use App\Domain\Practice\Services\Modes\ModeRegistry;
use App\Domain\Practice\Services\Modes\PracticeModeHandler;
use App\Domain\Practice\Services\Modes\ReplaceableElements;
use App\Domain\Practice\Support\IsoTime;
use App\Domain\Practice\Support\JsonbKeyOrder;
use App\Domain\Practice\Support\SeededShuffle;
use App\Models\Learner;
use App\Models\PracticeAttempt;
use App\Models\PracticeSession;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The solo practice session (docs/16 §1.3, §6): open / find / view / answer / replace / closeExpired.
 *
 * ONE active session per learner is a fact of the database (`active_learner_id` UNIQUE, NULL after the end). Everything
 * that changes a session happens under `FOR UPDATE` of its row, in the order of docs/16 §9: the session -> its attempts ->
 * the product events (AFTER the commit). The service is mode-agnostic: what an element looks like, what an answer means and
 * how it is graded is the {@see PracticeModeHandler} of the mode; the snapshot is the only source of truth while a game is on -
 * `practice_items` and `words` are not read.
 *
 * The answer (docs/16 §6.3), under the lock, in this order:
 *   1. a repeated `request_id` -> the stored `result` and the CURRENT view (even when the session has ended since: a lost
 *      answer to the last element must not turn into a 410 on the retry); a repeat is of the SAME kind - the `request_id` of a
 *      swap sent as an answer (or the other way round) is 409 `request_id_reused`;
 *   2. an ended session -> 410; a session past `expires_at` is closed (`expired`) and answers 410;
 *   3. an unknown element -> 422; an element that is already answered -> 409 `answer_already_accepted` (with its verdict);
 *      an element that is not the current one -> 409 `element_not_current` (with the current id);
 *   4. the handler validates the shape and grades -> an attempt row, the new state, the counters, maybe the end.
 * (docs/16 §6.3 checks "not current" before "already accepted"; an element answered earlier is never the current one,
 * so that order would never say `answer_already_accepted`, which §14.2 expects for a second tab.)
 *
 * @phpstan-type ActiveLesson array{stage: int|null, number: int|null, title: string|null}
 * @phpstan-type ActiveSummary array{id: int, mode: string, course: string, course_title: string, lesson_id: int|null, lesson: ActiveLesson|null, progress: array{done: int, total: int}}
 */
#[Scoped]
final class PracticeSessionService
{
    /** `deadline_at` is compared to a bound written with its milliseconds (a date binding would drop them). */
    private const DEADLINE_FORMAT = 'Y-m-d H:i:s.v';

    public function __construct(
        private readonly PracticeAccess $access,
        private readonly PracticeMaterialService $material,
        private readonly PracticeSnapshotBuilder $snapshots,
        private readonly ModeRegistry $modes,
        private readonly LocaleResolver $locales,
        private readonly ProductEventRecorder $events,
        private readonly PracticeLimits $limits,
        private readonly PracticeRecords $records,
        private readonly SessionScoreRecorder $scores,
        private readonly EntitlementResolver $entitlements,
    ) {}

    /**
     * Opens a solo session. Not inside an outer transaction: after a unique violation (two tabs) the winner is read again.
     *
     * - the Free limit of the day (docs/18 G1, {@see PracticeLimits}): after the access and the switch of the mode, a Free learner
     *   who has opened `practice.free_limits.sessions_per_day` sessions today is refused 403 `practice_limit_reached` before any
     *   material is read; the place is TAKEN in the transaction, under the lock of the learner's row, before the active session
     *   is looked at (two tabs racing for the last place: one opens). ONE retry of the mistakes per source opened today is free of
     *   the limit; a second retry of the same source, a retry of a retry and a retry of an older session take a place like a session;
     * - an active session and no `$replaceActive` -> 409 `practice_session_active` (with its details); with the flag it is
     *   finished (`replaced`); one past its `expires_at` is finished (`expired`) either way;
     * - `$retryOf`: the id of a FINISHED session of the learner; mode, course and lesson are taken from it, the material is its
     *   mistakes, the seed is new; nothing (enough) to repeat -> 409 `retry_not_available` ({@see retryBlocker()}: the same decision
     *   as the `retry_available` of the summary);
     * - the order of the work: an unfinished session and no `$replaceActive` is a 409 BEFORE the snapshot is built (the reads of the
     *   material, the disk, the event `practice.not_enough_material` would be work for nothing); with the flag the snapshot comes
     *   first - a 422 leaves the unfinished session alone - and only then, in the transaction, the old one is closed and the new
     *   one created;
     * - two tabs at once: the loser of the race gets the winner's session when it is the same practice (same mode, course,
     *   lesson), else the 409.
     *
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_mode_disabled | practice_limit_reached |
     *                           course_not_found | lesson_not_found | lesson_not_in_course | practice_not_enough_material |
     *                           practice_session_active | practice_session_not_found | retry_not_available
     */
    public function open(
        Learner $learner,
        PracticeMode $mode,
        string $courseSlug,
        ?int $lessonId,
        string $source,
        bool $replaceActive,
        ?int $retryOf,
        ?CarbonImmutable $now = null,
    ): PracticeSession {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($learner);

        $retrySource = $retryOf === null ? null : $this->retrySource($learner, $retryOf, $now);
        $retryMaterial = null;
        if ($retrySource !== null) {
            $retryMaterial = $this->retryMaterial($retrySource);
            $blocked = $this->retryBlocker($retrySource, $retryMaterial, $learner);
            if ($blocked !== null) {
                throw $blocked;
            }
            $mode = $retrySource->mode;
            $source = PracticeSession::SOURCE_RETRY;
        }
        $this->access->assertModeEnabled($mode);
        $this->limits->assertSessionAllowed($learner, $now, $retrySource);

        if ($retrySource !== null) {
            $course = $this->material->courseById($retrySource->course_id, $learner);
            $lesson = $retrySource->lesson_id === null ? null : $this->material->lesson($course, $retrySource->lesson_id, $learner);
        } else {
            $course = $this->material->course($courseSlug, $learner);
            $lesson = $lessonId === null ? null : $this->material->lesson($course, $lessonId, $learner);
        }

        $locale = $this->locales->forLearner($learner);
        $locales = new LocaleSet([$locale]);
        // The seed exists before the material is read: a whole course is read over a sample chosen by it.
        $seed = SeededShuffle::newSeed();
        $scope = MaterialScope::forPlay($course, $lesson, $retryMaterial, $seed);

        if (! $replaceActive) {
            $busy = $this->activeOf($learner);
            if ($busy !== null && $this->isTimeOver($busy, $now)) {
                // A timed game whose clock has run out is over, whoever has not closed it so far: it does not block a new one.
                $this->closeTimeOver($busy, $learner, $now);
                $busy = $this->activeOf($learner);
            }
            if ($busy !== null && $busy->expires_at->gt($now)) {
                throw PracticeException::sessionActive($this->activeDetails($busy));
            }
        }

        $snapshot = $this->buildSnapshot($mode, $scope, $learner, $locales, $retrySource !== null, $seed);

        $attributes = [
            'learner_id' => $learner->id,
            'active_learner_id' => $learner->id,
            'mode' => $mode,
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'source' => $source,
            'retry_of_session_id' => $retrySource?->id,
            'status' => SessionStatus::Active,
            'finish_reason' => null,
            'snapshot' => $snapshot->toArray(),
            'state' => self::initialState(),
            'total' => $snapshot->count(),
            'answered' => 0,
            'correct_first' => 0,
            'hints' => 0,
            'mismatches' => 0,
            'score' => 0,
            'deadline_at' => null,
            'locale' => $locale,
            'expires_at' => $now->addHours($this->ttlHours()),
            'started_at' => $now,
            'finished_at' => null,
        ];
        self::assertShape($attributes);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $outcome = DB::transaction(function () use ($learner, $attributes, $replaceActive, $retrySource, $now): PracticeSession|PracticeException {
                    // The learner's row first (Free only), then the session row: the refusal is returned, thrown after the commit.
                    // A retry is free once per source opened today; any other retry takes a place like a session (docs/16 §3.2).
                    $refusal = $this->limits->claimSession($learner, $now, $retrySource);
                    if ($refusal !== null) {
                        return $refusal;
                    }

                    /** @var PracticeSession|null $active */
                    $active = PracticeSession::query()->where('active_learner_id', $learner->id)->lockForUpdate()->first();

                    if ($active !== null) {
                        if ($active->expires_at->lte($now)) {
                            $this->finish($active, FinishReason::Expired, $now, $learner);
                        } elseif ($this->isTimeOver($active, $now)) {
                            $this->finish($active, FinishReason::TimeOver, $now, $learner);
                        } elseif ($replaceActive) {
                            $this->finish($active, FinishReason::Replaced, $now, $learner);
                        } else {
                            throw PracticeException::sessionActive($this->activeDetails($active));
                        }
                    }

                    $session = PracticeSession::query()->create($attributes);

                    DB::afterCommit(fn () => $this->events->record(ProductEventName::PracticeSessionStarted, [
                        'session_id' => $session->id,
                        'mode' => $session->mode->value,
                        'course_id' => $session->course_id,
                        'lesson_id' => $session->lesson_id,
                        'source' => $session->source,
                        'total' => $session->total,
                        'retry' => $retrySource !== null,
                    ], learner: $learner));

                    return $session;
                });
                if ($outcome instanceof PracticeException) {
                    throw $outcome;
                }

                return $outcome;
            } catch (UniqueConstraintViolationException) {
                // Two tabs at once: the other one has just opened a session for this learner.
                $winner = $this->activeOf($learner);
                if ($winner !== null && $winner->mode === $mode && $winner->course_id === $course->id && $winner->lesson_id === $lesson?->id) {
                    return $winner;
                }
                if ($winner !== null && ! $replaceActive) {
                    throw PracticeException::sessionActive($this->activeDetails($winner));
                }
                // The winner has ended already, or the learner asked to replace whatever is active: try once more.
            }
        }

        throw new LogicException('Could not open a practice session: the active one keeps changing under us.');
    }

    /**
     * The learner's OWN session by id (somebody else's looks like a missing one). A session past `expires_at` that the
     * scheduler has not closed yet is closed here (`expired`). Needs access to the practice.
     *
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_session_not_found
     */
    public function find(Learner $learner, int $id, ?CarbonImmutable $now = null): PracticeSession
    {
        $this->access->assertCanPractice($learner);

        /** @var PracticeSession|null $session */
        $session = PracticeSession::query()->where('id', $id)->where('learner_id', $learner->id)->first();
        if ($session === null) {
            throw PracticeException::sessionNotFound();
        }

        return $this->expireIfDue($session, $learner, $now ?? CarbonImmutable::now());
    }

    /**
     * The learner's active session, if any (the hub shows "continue"); one past its end is closed first and not returned.
     */
    public function activeFor(Learner $learner, ?CarbonImmutable $now = null): ?PracticeSession
    {
        $session = $this->activeOf($learner);
        if ($session === null) {
            return null;
        }

        $session = $this->expireIfDue($session, $learner, $now ?? CarbonImmutable::now());

        return $session->isActive() ? $session : null;
    }

    /**
     * What the hub and the 409 `practice_session_active` tell about an active session: where it is by id AND by name - the title of
     * the course in the language of the session (`course_title`) and the module / number / title of the lesson (`lesson`, null for the
     * practice of a course, and for a snapshot that has no names) - so that "Continue" can say which one it is for a place the screen
     * has not seen. The names are in the snapshot that is decoded for the slug anyway: no query (docs/16 §13).
     *
     * @return ActiveSummary
     */
    public function activeSummary(PracticeSession $session): array
    {
        $snapshot = Snapshot::fromArray($session->snapshot);
        $named = $snapshot->hasLessonFacts();

        return [
            'id' => $session->id,
            'mode' => $session->mode->value,
            'course' => $snapshot->courseSlug,
            'course_title' => $snapshot->courseTitleFor($session->locale),
            'lesson_id' => $session->lesson_id,
            'lesson' => $session->lesson_id !== null && $named
                ? ['stage' => $snapshot->lessonStage, 'number' => $snapshot->lessonNumber, 'title' => $snapshot->lessonTitleFor($session->locale)]
                : null,
            'progress' => ['done' => $session->answered, 'total' => $session->total],
        ];
    }

    /**
     * The session as the client may see it: the current element through the `project()` of its mode, or - once the
     * session has ended - the summary. No query.
     */
    public function view(PracticeSession $session, Learner $learner, ?CarbonImmutable $now = null): SessionView
    {
        $snapshot = Snapshot::fromArray($session->snapshot);
        $handler = $this->modes->for($session->mode);

        $current = null;
        $summary = null;
        // A timed session that has not been started has no board yet: the first round is seen only once the clock runs (`POST /start`).
        $waiting = $session->mode->isTimed() && $session->deadline_at === null;
        if ($session->isActive()) {
            $element = $waiting ? null : $snapshot->at((int) ($session->state['current'] ?? 0));
            if ($element !== null) {
                $current = $handler->project($element, $session->locale, $this->elementState($session, $element));
            }
        } else {
            $summary = $this->summary($session, $snapshot, $handler, $learner);
        }

        $timed = null;
        if ($session->mode->isTimed()) {
            $timed = [
                'seconds' => $this->timedSeconds(),
                'deadline_at' => $session->deadline_at,
                'started' => $session->deadline_at !== null,
                'score' => $session->score,
                'penalty_ms' => $this->penaltyMs(),
            ];
        }

        return new SessionView(
            id: $session->id,
            status: $session->status->value,
            mode: $session->mode->value,
            source: $session->source,
            retryOf: $session->retry_of_session_id,
            course: ['slug' => $snapshot->courseSlug, 'title' => $snapshot->courseTitleFor($session->locale)],
            lesson: $session->lesson_id === null ? null : [
                'id' => $session->lesson_id,
                'stage' => $snapshot->lessonStage,
                'number' => $snapshot->lessonNumber,
                'title' => $snapshot->lessonTitleFor($session->locale),
            ],
            done: $session->answered,
            total: $session->total,
            correctFirst: $session->correct_first,
            hints: $session->hints,
            mismatches: $session->mismatches,
            expiresAt: $session->expires_at,
            serverNow: $now ?? CarbonImmutable::now(),
            current: $current,
            summary: $summary,
            timed: $timed,
        );
    }

    /**
     * Takes an answer (see the class docblock for the order of the checks). The session may be given by id: nothing is read
     * before the lock (one read of the row, not two).
     *
     * @param  array<string, mixed>  $answer
     *
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_session_not_found | practice_session_closed |
     *                           unknown_element_id | answer_already_accepted | element_not_current | invalid_answer_shape |
     *                           pair_already_matched | step_not_current
     */
    public function answer(
        PracticeSession|int $session,
        Learner $learner,
        string $requestId,
        string $elementId,
        array $answer,
        ?int $timeSpentMs,
        ?CarbonImmutable $now = null,
    ): AnswerOutcome {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($learner);
        $requestId = strtolower($requestId);
        $sessionId = $session instanceof PracticeSession ? $session->id : $session;

        $outcome = DB::transaction(function () use ($sessionId, $learner, $requestId, $elementId, $answer, $timeSpentMs, $now): AnswerOutcome|PracticeException {
            $locked = $this->lock($sessionId, $learner);
            if ($locked === null) {
                return PracticeException::sessionNotFound();
            }

            $prior = $this->attemptOf($locked, $requestId);
            if ($prior !== null) {
                // A repeat of an answer; the id of a swap is not one.
                return $prior->kind === PracticeAttempt::KIND_REPLACE
                    ? PracticeException::requestIdReused()
                    : new AnswerOutcome($prior->result, $this->view($locked, $learner, $now));
            }

            $closed = $this->refuseEnded($locked, $learner, $now);
            if ($closed !== null) {
                return $closed;
            }

            $gated = $this->timedGate($locked, $learner, $now);
            if ($gated !== null) {
                return $gated;
            }

            return $this->accept($locked, $learner, $requestId, $elementId, $answer, $timeSpentMs, $now);
        });

        // An error raised AFTER the commit, so that the closing of an expired session is kept.
        if ($outcome instanceof PracticeException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * Starts the clock of a timed session (docs/16 §5.5a): `deadline_at = now + seconds`, once. The server's clock, the only one:
     * a repeat (a second tab, a retried request) changes nothing and returns the same `deadline_at`. A session whose clock has run out
     * meanwhile is closed (`time_over`) and returned finished. Under the lock of the session.
     *
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_session_not_found | practice_not_timed |
     *                           practice_session_closed
     */
    public function start(PracticeSession|int $session, Learner $learner, ?CarbonImmutable $now = null): SessionView
    {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($learner);
        $sessionId = $session instanceof PracticeSession ? $session->id : $session;

        $outcome = DB::transaction(function () use ($sessionId, $learner, $now): SessionView|PracticeException {
            $locked = $this->lock($sessionId, $learner);
            if ($locked === null) {
                return PracticeException::sessionNotFound();
            }
            if (! $locked->mode->isTimed()) {
                return PracticeException::notTimed();
            }

            $closed = $this->refuseEnded($locked, $learner, $now);
            if ($closed !== null) {
                return $closed;
            }

            if ($locked->deadline_at === null) {
                $state = $locked->state;
                $state['timed'] = ['started_at' => IsoTime::format($now), 'penalty_total_ms' => 0, 'is_record' => false];
                $locked->forceFill(['deadline_at' => $now->addSeconds($this->timedSeconds()), 'state' => $state])->save();
            } elseif ($this->isTimeOver($locked, $now)) {
                $this->finish($locked, FinishReason::TimeOver, $now, $learner);
            }

            return $this->view($locked, $learner, $now);
        });

        if ($outcome instanceof PracticeException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * Swaps the current element for a spare without a penalty (a dictation whose audio does not play, docs/16 §10.4): the
     * next candidate of the pool, or - when the pool has none - the element goes and the session gets shorter (never below one
     * element). Counted: `practice.solo.dictation.max_replacements` per session. A repeated `request_id` changes nothing.
     *
     * @throws PracticeException practice_session_not_found | practice_session_closed | replace_not_allowed (not_dictation | not_current |
     *                           limit) | unknown_element_id
     */
    public function replace(
        PracticeSession|int $session,
        Learner $learner,
        string $requestId,
        string $elementId,
        string $reason,
        ?CarbonImmutable $now = null,
    ): SessionView {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($learner);
        $requestId = strtolower($requestId);
        $sessionId = $session instanceof PracticeSession ? $session->id : $session;

        // The disk is read HERE, before the lock of the session (docs/16 §9 rule 10): which spares of the pool have their clip.
        $playable = $this->playableSpares($sessionId, $learner);

        $outcome = DB::transaction(function () use ($sessionId, $learner, $requestId, $elementId, $reason, $now, $playable): SessionView|PracticeException {
            $locked = $this->lock($sessionId, $learner);
            if ($locked === null) {
                return PracticeException::sessionNotFound();
            }
            $prior = $this->attemptOf($locked, $requestId);
            if ($prior !== null) {
                // A repeat of a swap; the id of an answer is not one.
                return $prior->kind === PracticeAttempt::KIND_REPLACE ? $this->view($locked, $learner, $now) : PracticeException::requestIdReused();
            }

            $closed = $this->refuseEnded($locked, $learner, $now);
            if ($closed !== null) {
                return $closed;
            }

            return $this->swap($locked, $learner, $requestId, $elementId, $reason, $now, $playable);
        });

        if ($outcome instanceof PracticeException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * The scheduler (`practice:close-expired`, every 15 minutes): every active session past its `expires_at` becomes
     * finished / `expired` and lets go of `active_learner_id`. One conditional UPDATE per session, no lock taken in advance - a
     * session that a request closed in the meantime is skipped and raises no second event.
     *
     * @return int sessions closed by this run
     */
    public function closeExpired(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $closed = 0;

        PracticeSession::query()
            ->select(['id', 'learner_id', 'mode', 'total', 'answered', 'correct_first', 'hints', 'mismatches', 'score', 'deadline_at', 'started_at'])
            ->with('learner')
            ->where('status', SessionStatus::Active->value)
            ->where('expires_at', '<=', $now)
            ->lazyById(200)
            ->each(function (PracticeSession $session) use ($now, &$closed): void {
                if ($this->claimExpired($session->id, $now)) {
                    $closed++;
                    $session->forceFill(['finished_at' => $now]);
                    $this->recordFinished($session, FinishReason::Expired, $session->learner);
                }
            });

        // The timed games whose clock has run out (deadline + the grace), long before `expires_at`: `time_over`, the record kept. Each one
        // is read again under its lock, so a request that closed it in the meantime is skipped and raises no second event.
        PracticeSession::query()
            ->select(['id', 'learner_id'])
            ->with('learner')
            ->where('status', SessionStatus::Active->value)
            ->where('mode', PracticeMode::PairsTimed->value)
            ->where('deadline_at', '<=', $now->subMilliseconds($this->graceMs())->format(self::DEADLINE_FORMAT))
            ->lazyById(200)
            ->each(function (PracticeSession $session) use ($now, &$closed): void {
                if ($this->closeTimeOver($session, $session->learner, $now)) {
                    $closed++;
                }
            });

        return $closed;
    }

    /**
     * Whether "repeat the mistakes" of the finished session would be accepted (docs/16 §6.1, §6.4): the `retry_available` of the
     * summary. The very decision the opening makes ({@see retryBlocker()}).
     */
    public function retryAvailable(PracticeSession $session, Learner $learner): bool
    {
        if ($session->mode->isTimed()) {
            return false;
        }

        return $this->retryBlocker($session, $this->retryMaterial($session), $learner) === null;
    }

    /**
     * Why a finished session cannot be repeated, or null when it can: ONE decision for the button of the summary and for the opening
     * of the retry, so the button does not lead to a refusal that could be known in advance. In the order the opening reports:
     *   1. there is something to repeat - pairs: at least `practice.solo.pairs.min_per_round` words; the others: a task or a word
     *      (no query) - else `retry_not_available`;
     *   2. the learner may practice and the mode is switched on (no query) - `practice_unavailable`, `practice_pro_required`,
     *      `practice_mode_disabled`;
     *   3. the tasks among the mistakes can still be played - published, their target words active and introduced, a dictation with its
     *      audio ready - or a word is left to play: ONE statement ({@see PracticeMaterialService::retryItemStock()}), none when there are
     *      no tasks among the mistakes (pairs). Else `retry_not_available`.
     * What this does not look at - a word of a pairs round that is gone, two translations that clash now - the snapshot of the opening
     * does, and refuses with the same `retry_not_available`.
     */
    private function retryBlocker(PracticeSession $source, RetryMaterial $material, Learner $learner): ?PracticeException
    {
        if ($source->mode->isTimed()) {
            return PracticeException::retryNotAvailable(); // a game against the clock is played again from the start
        }

        $words = count($material->wordIds);
        $items = count($material->itemIds);

        $enough = $source->mode === PracticeMode::Pairs
            ? $words >= max(1, (int) config('practice.solo.pairs.min_per_round'))
            : $words + $items >= 1;
        if (! $enough) {
            return PracticeException::retryNotAvailable();
        }

        $access = $this->access->state($learner);
        if ($access->isProRequired()) {
            return PracticeException::proRequired();
        }
        if (! $access->isAvailable()) {
            return PracticeException::unavailable();
        }
        if (! $source->mode->isEnabled()) {
            return PracticeException::modeDisabled($source->mode);
        }

        if ($source->mode !== PracticeMode::Pairs && $items > 0 && $words + $this->material->retryItemStock($material->itemIds, $learner) < 1) {
            return PracticeException::retryNotAvailable();
        }

        return null;
    }

    /**
     * Which spares of the pool of a dictation can be played, found BEFORE the lock of {@see replace()}: the check reads the disk, and the
     * transactions of the practice wait for nothing (docs/16 §9 rule 10). One read of the session without a lock; the pool only shrinks,
     * so what the locked row holds later was in it. Nothing playable (not a dictation, no such session...): the empty list - the swap
     * under the lock then answers with its own refusal or takes the element out.
     *
     * @return list<string>
     */
    private function playableSpares(int $sessionId, Learner $learner): array
    {
        /** @var PracticeSession|null $peek */
        $peek = PracticeSession::query()->where('id', $sessionId)->where('learner_id', $learner->id)->first();
        $handler = $this->modes->for(PracticeMode::Dictation);
        if ($peek === null || $peek->mode !== PracticeMode::Dictation || ! $peek->isActive() || ! $handler instanceof ReplaceableElements) {
            return [];
        }

        return $handler->playableSpares(Snapshot::fromArray($peek->snapshot)->pool);
    }

    /**
     * The state of a new session (docs/16 §6.2).
     *
     * @return array<string, mixed>
     */
    private static function initialState(): array
    {
        return ['current' => 0, 'elements' => [], 'pairs' => [], 'replacements' => 0, 'replaced' => []];
    }

    /**
     * The `CHECK`s of `practice_sessions` that only PostgreSQL enforces (docs/16 §2.9): the same on every driver.
     *
     * @param  array<string, mixed>  $attributes
     */
    private static function assertShape(array $attributes): void
    {
        $active = ($attributes['status'] ?? null) === SessionStatus::Active;
        $owner = $attributes['active_learner_id'] ?? null;

        if ($active !== ($owner !== null) || ($owner !== null && $owner !== $attributes['learner_id'])) {
            throw new LogicException('A practice session is active exactly when it has active_learner_id = learner_id.');
        }
    }

    /**
     * The snapshot; a mode that cannot be played (or that has too little material) is a 422 with the numbers - and the event.
     * For a retry the same lack is `retry_not_available`.
     */
    private function buildSnapshot(PracticeMode $mode, MaterialScope $scope, Learner $learner, LocaleSet $locales, bool $retry, string $seed): Snapshot
    {
        $handler = $this->modes->for($mode);

        try {
            return $this->snapshots->withFullMaterialFallback($scope, function (MaterialScope $scope) use ($handler, $mode, $learner, $locales, $seed): Snapshot {
                $availability = $handler->availability($scope, $learner, $locales);
                if (! $availability->isAvailable) {
                    throw PracticeException::notEnoughMaterial($mode, $availability, $scope->course->slug, $scope->lesson?->id);
                }

                $size = match ($mode) {
                    PracticeMode::Pairs => max(1, (int) config('practice.solo.pairs.rounds')),
                    PracticeMode::PairsTimed => max(1, (int) config('practice.solo.pairs_timed.rounds')),
                    default => max(1, (int) config('practice.solo.items.size')),
                };

                return $this->snapshots->build($mode, $scope, $learner, $locales, $size, strictSize: false, seed: $seed);
            });
        } catch (PracticeException $e) {
            if ($e->errorCode !== PracticeException::NOT_ENOUGH_MATERIAL) {
                throw $e;
            }
            if ($retry) {
                throw PracticeException::retryNotAvailable();
            }

            $this->events->record(ProductEventName::PracticeNotEnoughMaterial, [
                'mode' => $mode->value,
                'course_id' => $scope->course->id,
                'lesson_id' => $scope->lesson?->id,
                'available' => $e->details['available'] ?? 0,
                'required' => $e->details['required'] ?? 0,
                'reason' => $e->details['reason'] ?? null,
                'battle' => false,
            ], learner: $learner);

            throw $e;
        }
    }

    /**
     * The finished session whose mistakes are repeated: the learner's own (anything else is "not found"), and ended.
     *
     * @throws PracticeException practice_session_not_found | retry_not_available
     */
    private function retrySource(Learner $learner, int $id, CarbonImmutable $now): PracticeSession
    {
        /** @var PracticeSession|null $source */
        $source = PracticeSession::query()->where('id', $id)->where('learner_id', $learner->id)->first();
        if ($source === null) {
            throw PracticeException::sessionNotFound();
        }

        $source = $this->expireIfDue($source, $learner, $now);
        if ($source->isActive()) {
            throw PracticeException::retryNotAvailable();
        }

        return $source;
    }

    /**
     * What the learner got wrong in a session, as ids of words and tasks (docs/16 §6.1): the elements with a verdict that is not
     * "correct"; for a round of pairs the words of `wrong_left`. The keys it reads from the snapshot: `item_id`, `word_id` of
     * an element, `left[].id` / `left[].word_id` of a round.
     */
    private function retryMaterial(PracticeSession $session): RetryMaterial
    {
        $snapshot = Snapshot::fromArray($session->snapshot);

        $wordIds = [];
        $itemIds = [];
        foreach ($snapshot->elements as $element) {
            $state = $this->storedState($session, $element);
            if (! $state->isMistake()) {
                continue;
            }

            if ($element->isPairsRound()) {
                $wrong = (array) ($state->extra['wrong_left'] ?? []);
                foreach ((array) $element->get('left', []) as $left) {
                    if (is_array($left) && in_array($left['id'] ?? null, $wrong, true) && isset($left['word_id'])) {
                        $wordIds[] = (int) $left['word_id'];
                    }
                }

                continue;
            }

            if (isset($element->data['item_id'])) {
                $itemIds[] = (int) $element->data['item_id'];
            }
            if (isset($element->data['word_id'])) {
                $wordIds[] = (int) $element->data['word_id'];
            }
        }

        return new RetryMaterial(array_values(array_unique($wordIds)), array_values(array_unique($itemIds)));
    }

    /** @return array{session_id: int, mode: string, course: string, course_title: string, lesson_id: int|null, lesson: ActiveLesson|null, progress: array{done: int, total: int}} */
    private function activeDetails(PracticeSession $session): array
    {
        $summary = $this->activeSummary($session);

        return [
            'session_id' => $summary['id'],
            'mode' => $summary['mode'],
            'course' => $summary['course'],
            'course_title' => $summary['course_title'],
            'lesson_id' => $summary['lesson_id'],
            'lesson' => $summary['lesson'],
            'progress' => $summary['progress'],
        ];
    }

    private function activeOf(Learner $learner): ?PracticeSession
    {
        /** @var PracticeSession|null $session */
        $session = PracticeSession::query()->where('active_learner_id', $learner->id)->first();

        return $session;
    }

    private function lock(int $id, Learner $learner): ?PracticeSession
    {
        /** @var PracticeSession|null $session */
        $session = PracticeSession::query()->where('id', $id)->where('learner_id', $learner->id)->lockForUpdate()->first();

        return $session;
    }

    private function attemptOf(PracticeSession $session, string $requestId): ?PracticeAttempt
    {
        /** @var PracticeAttempt|null $attempt */
        $attempt = PracticeAttempt::query()->where('session_id', $session->id)->where('request_id', $requestId)->first();

        return $attempt;
    }

    /**
     * An ended session answers 410; one that is past its time is closed (kept: the caller returns the error after the commit).
     * Under the lock of the session.
     */
    private function refuseEnded(PracticeSession $locked, Learner $learner, CarbonImmutable $now): ?PracticeException
    {
        if (! $locked->isActive()) {
            return PracticeException::sessionClosed($locked->finish_reason);
        }
        if ($locked->expires_at->lte($now)) {
            $this->finish($locked, FinishReason::Expired, $now, $learner);

            return PracticeException::sessionClosed(FinishReason::Expired);
        }

        return null;
    }

    /**
     * Grades the answer and writes the attempt, the state and the counters; ends the session with the last element.
     *
     * @param  array<string, mixed>  $answer
     */
    private function accept(
        PracticeSession $session,
        Learner $learner,
        string $requestId,
        string $elementId,
        array $answer,
        ?int $timeSpentMs,
        CarbonImmutable $now,
    ): AnswerOutcome {
        $snapshot = Snapshot::fromArray($session->snapshot);
        $element = $snapshot->element($elementId) ?? throw PracticeException::unknownElementId();
        $elementState = $this->elementState($session, $element);

        if ($elementState->answered) {
            throw PracticeException::answerAlreadyAccepted($elementState->verdict);
        }

        $state = $session->state;
        $index = (int) ($state['current'] ?? 0);
        $current = $snapshot->at($index);
        if ($current === null || $current->id !== $element->id) {
            throw PracticeException::elementNotCurrent($current?->id);
        }

        $result = $this->modes->for($session->mode)->grade($element, $answer, $elementState);

        // A timed game (docs/16 §5.5a): a right match is a point, a wrong one costs TIME - the deadline moves closer. Only here, under the lock.
        $timed = $session->mode->isTimed();
        $penalty = $timed && $result->verdict === Verdict::Wrong ? $this->penaltyMs() : 0;

        $pair = $element->isPairsRound() ? Arr::only($result->normalizedAnswer, ['left_id', 'right_id']) : null;
        $body = ['verdict' => $result->verdict->value, 'first_attempt' => $result->firstAttempt, 'reveal' => $result->reveal, 'pair' => $pair];
        if ($element->isPairsRound()) {
            $body['round_done'] = $result->final;
        }
        // A multi-step element ("find the mistake", docs/16 §6.3): whether this answer ended it, as `round_done` of the pairs.
        if ($session->mode->isMultiStep()) {
            $body['element_done'] = $result->final;
        }
        if ($timed) {
            $body['penalty_ms'] = $penalty;
        }
        $body = JsonbKeyOrder::object($body);

        PracticeAttempt::query()->create([
            'session_id' => $session->id,
            'learner_id' => $learner->id,
            'request_id' => $requestId,
            'element_id' => $element->id,
            'kind' => $element->isPairsRound() ? PracticeAttempt::KIND_PAIR : ($result->verdict === Verdict::Skipped ? PracticeAttempt::KIND_SKIP : PracticeAttempt::KIND_ANSWER),
            'payload' => $result->normalizedAnswer,
            'verdict' => $result->verdict,
            'is_first' => $result->firstAttempt,
            'result' => $body,
            'time_spent_ms' => $timeSpentMs,
            'accepted_at' => $now,
        ]);

        $answered = $session->answered;
        if ($result->extra !== null) {
            $state['pairs'][$element->id] = $result->extra;
        }
        if ($result->final) {
            $state['elements'][$element->id] = (new ElementState(
                answered: true,
                verdict: $result->verdict,
                first: $result->firstAttempt,
                hints: $result->verdict === Verdict::Skipped ? 1 : 0,
                answer: $result->normalizedAnswer,
                answeredAt: IsoTime::format($now),
            ))->toStored();
            $state['current'] = $index + 1;
            $answered++;
        }

        $completed = $result->final && $state['current'] >= $session->total;

        $extra = [];
        if ($timed) {
            $score = $session->score + ($result->verdict === Verdict::Correct ? 1 : 0);
            $deadline = $session->deadline_at?->subMilliseconds($penalty);
            $state['timed'] = [...(array) ($state['timed'] ?? []), 'penalty_total_ms' => (int) ($state['timed']['penalty_total_ms'] ?? 0) + $penalty];
            if ($completed) {
                // Every round is done before the clock: the best score of the learner is settled in this transaction (the lock of the session is held).
                $state['timed']['is_record'] = $this->records->record($learner->id, $session->mode, $score, $session->id, $now);
            }
            $extra = ['score' => $score, 'deadline_at' => $deadline];
        }

        // `correct_first`: of an element only its final step counts (a right `locate` of "find the mistake" is not the right element); of
        // the pairs every right match of a first try, as before.
        $settled = $result->final || $element->isPairsRound();

        $updates = [
            'state' => $state,
            'answered' => $answered,
            'correct_first' => $session->correct_first + ($settled && $result->verdict === Verdict::Correct && $result->firstAttempt ? 1 : 0),
            'hints' => $session->hints + ($result->verdict === Verdict::Skipped ? 1 : 0),
            'mismatches' => $session->mismatches + ($element->isPairsRound() && $result->verdict === Verdict::Wrong ? 1 : 0),
            ...$extra,
        ];
        if ($completed) {
            $updates += ['status' => SessionStatus::Finished, 'finish_reason' => FinishReason::Completed, 'finished_at' => $now, 'active_learner_id' => null];
            // The rating points of the finished session (docs/44 §3.2), after the record (the order of the locks), in the same UPDATE.
            $updates += $this->settle($session, $snapshot, $state, FinishReason::Completed, $learner, $now);
        }

        $session->forceFill($updates)->save();

        if ($completed) {
            DB::afterCommit(fn () => $this->recordFinished($session, FinishReason::Completed, $learner));
        }

        return new AnswerOutcome($body, $this->view($session, $learner, $now));
    }

    /**
     * The body of {@see replace()} under the lock. The disk is not touched here: the spares that can be played were found before
     * the lock and the swap chooses among them.
     *
     * @param  list<string>  $playable  {@see playableSpares()}
     */
    private function swap(PracticeSession $session, Learner $learner, string $requestId, string $elementId, string $reason, CarbonImmutable $now, array $playable): SessionView|PracticeException
    {
        $handler = $this->modes->for($session->mode);
        if ($session->mode !== PracticeMode::Dictation || ! $handler instanceof ReplaceableElements) {
            return PracticeException::replaceNotAllowed(PracticeException::REPLACE_NOT_DICTATION);
        }

        $snapshot = Snapshot::fromArray($session->snapshot);
        $index = $snapshot->indexOf($elementId);
        if ($index === null) {
            return PracticeException::unknownElementId();
        }

        $state = $session->state;
        if ($index !== (int) ($state['current'] ?? 0)) {
            return PracticeException::replaceNotAllowed(PracticeException::REPLACE_NOT_CURRENT);
        }

        $replacements = (int) ($state['replacements'] ?? 0);
        if ($replacements >= $this->maxReplacements()) {
            return PracticeException::replaceNotAllowed(PracticeException::REPLACE_LIMIT);
        }

        $old = $snapshot->elements[$index];
        $swap = $handler->replacement($old, $snapshot->pool, new LocaleSet($snapshot->locales), $playable);

        $elements = $snapshot->elements;
        if ($swap !== null) {
            [$new, $pool] = $swap;
            $elements[$index] = $new;
            $snapshot = $snapshot->withElements(array_values($elements))->withPool($pool);
            $state['replaced'][$old->id] = $new->id;
        } else {
            if (count($elements) <= 1) {
                return PracticeException::replaceNotAllowed(PracticeException::REPLACE_LIMIT); // a session keeps at least one element
            }
            array_splice($elements, $index, 1);
            $snapshot = $snapshot->withElements($elements);
            $state['replaced'][$old->id] = null;
        }
        $snapshot->assertFits();
        $state['replacements'] = $replacements + 1;

        PracticeAttempt::query()->create([
            'session_id' => $session->id,
            'learner_id' => $learner->id,
            'request_id' => $requestId,
            'element_id' => $old->id,
            'kind' => PracticeAttempt::KIND_REPLACE,
            'payload' => ['reason' => $reason],
            'verdict' => null,
            'is_first' => false,
            'result' => ['replaced_with' => $swap === null ? null : $swap[0]->id],
            'time_spent_ms' => null,
            'accepted_at' => $now,
        ]);

        $updates = ['snapshot' => $snapshot->toArray(), 'state' => $state, 'total' => $snapshot->count()];
        // The element that went was the last one still to be answered: nothing is left to play.
        $completed = $snapshot->count() <= (int) $state['current'];
        if ($completed) {
            $updates += ['status' => SessionStatus::Finished, 'finish_reason' => FinishReason::Completed, 'finished_at' => $now, 'active_learner_id' => null];
            $updates += $this->settle($session, $snapshot, $state, FinishReason::Completed, $learner, $now);
        }
        $session->forceFill($updates)->save();

        DB::afterCommit(function () use ($session, $old, $learner, $completed): void {
            $this->events->record(ProductEventName::PracticeAudioFailed, [
                'session_id' => $session->id,
                'source' => $old->get('source'),
                'reason' => 'client_report',
                'verified' => false,
            ], learner: $learner);

            if ($completed) {
                $this->recordFinished($session, FinishReason::Completed, $learner);
            }
        });

        return $this->view($session, $learner, $now);
    }

    /**
     * Finishes a session that the caller holds under the lock (the new state is saved; the event follows the commit).
     */
    private function finish(PracticeSession $session, FinishReason $reason, CarbonImmutable $now, ?Learner $learner): void
    {
        $updates = [
            'status' => SessionStatus::Finished,
            'finish_reason' => $reason,
            'finished_at' => $now,
            'active_learner_id' => null,
        ];
        // A game that was played to its end (the clock or the last round) may set a record; one that was dropped (expired, replaced) may not.
        if ($session->mode->isTimed() && ($reason === FinishReason::TimeOver || $reason === FinishReason::Completed)) {
            $state = $session->state;
            $state['timed'] = [...(array) ($state['timed'] ?? []), 'is_record' => $this->records->record($session->learner_id, $session->mode, $session->score, $session->id, $now)];
            $updates['state'] = $state;
        }
        // The rating points (docs/44 §3.2): after the record (the order of the locks `practice_sessions → practice_records → learner_score_days`).
        $updates += $this->settle($session, Snapshot::fromArray($session->snapshot), $session->state, $reason, $learner, $now);
        $session->forceFill($updates)->save();

        DB::afterCommit(fn () => $this->recordFinished($session, $reason, $learner));
    }

    /**
     * The rating points of a session that ends now (docs/44 §2.2, §3.2), under the lock of its row, after `practice_records`: the first-try
     * right elements of the session ({@see earned()}) go to the recorder - a session played to its end (`completed` / `time_over`) that is
     * not a retry of the mistakes is paid, the others are settled with nothing - and the outcome comes back as the `rating_*` columns of the
     * finishing UPDATE (so the summary of a finished session needs no read of the journal). With the points off not a statement is run and
     * the columns stay NULL ("never settled"). The plan is asked only by the first credit of a rating day (the entitlement is cached).
     *
     * @param  array<string, mixed>  $state  the state of the session as it is being written
     * @return array<string, int|null>
     */
    private function settle(PracticeSession $session, Snapshot $snapshot, array $state, FinishReason $reason, ?Learner $learner, CarbonImmutable $now): array
    {
        if (! $this->scores->recordsPractice()) {
            return [];
        }

        $learnerId = (int) $session->learner_id;
        $outcome = $this->scores->recordSession(new ScoredSession(
            learnerId: $learnerId,
            sessionId: (int) $session->id,
            mode: $session->mode,
            earned: self::earned($snapshot, $state),
            eligible: ($reason === FinishReason::Completed || $reason === FinishReason::TimeOver) && $session->retry_of_session_id === null,
            plan: fn (): Plan => $this->entitlements->for($learner ?? Learner::query()->findOrFail($learnerId), $now)->plan,
            now: $now,
        ));

        // A session settled already (a race the unique index caught): its columns were written by the first finish - leave them.
        return $outcome->reason === PracticeScoreReason::Already ? [] : $outcome->sessionColumns();
    }

    /**
     * The first-try right elements of a session (docs/44 §2.2, owner's decision О3): a task, a word of a dictation or a pair answered right
     * at the first try - a typo counts (В8), a right answer after a wrong one, a skip and a replaced element do not. Of a round of pairs,
     * the matches whose word was never mismatched (`matched` less `wrong_left`), also of a round the clock cut short. From the state in
     * hand: no statement.
     *
     * @param  array<string, mixed>  $state
     */
    public static function earned(Snapshot $snapshot, array $state): int
    {
        $earned = 0;
        foreach ($snapshot->elements as $element) {
            if ($element->isPairsRound()) {
                $extra = $state['pairs'][$element->id] ?? [];
                $matched = is_array($extra) ? array_keys((array) ($extra['matched'] ?? [])) : [];
                $wrong = is_array($extra) ? (array) ($extra['wrong_left'] ?? []) : [];
                $earned += count(array_diff($matched, $wrong));

                continue;
            }

            $stored = $state['elements'][$element->id] ?? null;
            $element = ElementState::fromStored(is_array($stored) ? $stored : null);
            if ($element->answered && $element->first && ($element->verdict === Verdict::Correct || $element->verdict === Verdict::Typo)) {
                $earned++;
            }
        }

        return $earned;
    }

    /**
     * A session that is past its `expires_at` but still `active` is closed by one conditional UPDATE, the way the scheduler
     * does it; the event goes only for the request that really closed it. The model is brought up to date either way.
     */
    private function expireIfDue(PracticeSession $session, ?Learner $learner, CarbonImmutable $now): PracticeSession
    {
        if ($this->isTimeOver($session, $now) && ! $session->isExpiredAt($now)) {
            $this->closeTimeOver($session, $learner, $now);

            return $session->refresh();
        }

        if (! $session->isExpiredAt($now)) {
            return $session;
        }

        if ($this->claimExpired($session->id, $now)) {
            $session->forceFill([
                'status' => SessionStatus::Finished,
                'finish_reason' => FinishReason::Expired,
                'finished_at' => $now,
                'active_learner_id' => null,
            ])->syncOriginal();
            $this->recordFinished($session, FinishReason::Expired, $learner);

            return $session;
        }

        return $session->refresh();
    }

    /** The conditional UPDATE that closes one expired session; true when this call is the one that did. */
    private function claimExpired(int $id, CarbonImmutable $now): bool
    {
        return PracticeSession::query()
            ->whereKey($id)
            ->where('status', SessionStatus::Active->value)
            ->where('expires_at', '<=', $now)
            ->update([
                'status' => SessionStatus::Finished->value,
                'finish_reason' => FinishReason::Expired->value,
                'finished_at' => $now,
                'active_learner_id' => null,
                'updated_at' => $now,
            ]) === 1;
    }

    /** A timed session that is active, started and past `deadline_at` + the grace. */
    private function isTimeOver(PracticeSession $session, CarbonImmutable $now): bool
    {
        return $session->mode->isTimed() && $session->isTimeOverAt($now, $this->graceMs());
    }

    /**
     * Under the lock of a timed session (an answer, after `refuseEnded`): the clock must have been started, and the answer must come
     * before `deadline_at` + the grace. Else the game is over: it is closed here (`time_over`, the record kept) and the refusal
     * - with the score - is RETURNED, to be thrown after the commit. Null for a mode without a clock.
     */
    private function timedGate(PracticeSession $locked, Learner $learner, CarbonImmutable $now): ?PracticeException
    {
        if (! $locked->mode->isTimed()) {
            return null;
        }
        if ($locked->deadline_at === null) {
            return PracticeException::notStarted();
        }
        if ($this->isTimeOver($locked, $now)) {
            $this->finish($locked, FinishReason::TimeOver, $now, $learner);

            return PracticeException::timeOver($locked->score);
        }

        return null;
    }

    /**
     * Closes ONE timed session whose clock has run out - lazily (a read) or by the scheduler. Read again under its lock, so the
     * score is the last one and a session that somebody closed meanwhile is left alone: true only for the call that closed it.
     */
    private function closeTimeOver(PracticeSession $session, ?Learner $learner, CarbonImmutable $now): bool
    {
        return DB::transaction(function () use ($session, $learner, $now): bool {
            /** @var PracticeSession|null $locked */
            $locked = PracticeSession::query()->whereKey($session->id)->lockForUpdate()->first();
            if ($locked === null || ! $this->isTimeOver($locked, $now)) {
                return false;
            }
            $this->finish($locked, FinishReason::TimeOver, $now, $learner);

            return true;
        });
    }

    private function recordFinished(PracticeSession $session, FinishReason $reason, ?Learner $learner): void
    {
        $finishedAt = $session->finished_at ?? CarbonImmutable::now();

        $props = [
            'session_id' => $session->id,
            'mode' => $session->mode->value,
            'total' => $session->total,
            'answered' => $session->answered,
            'correct_first' => $session->correct_first,
            'hints' => $session->hints,
            'mismatches' => $session->mismatches,
            'reason' => $reason->value,
            'duration_ms' => max(0, ($finishedAt->getTimestamp() - $session->started_at->getTimestamp()) * 1000),
        ];
        if ($session->mode->isTimed()) {
            $props['score'] = $session->score;
            $props['deadline_at'] = $session->deadline_at === null ? null : IsoTime::format($session->deadline_at);
        }

        $this->events->record(ProductEventName::PracticeSessionFinished, $props, learner: $learner);
    }

    /**
     * The state of an element for the handler: what is stored, and the URL of its audio and the swaps left for `project()`.
     */
    private function elementState(PracticeSession $session, SnapshotElement $element): ElementState
    {
        $audioPath = $element->get('audio_path');
        $audioUrl = is_string($audioPath) && $audioPath !== ''
            ? route('twa.practice.sessions.audio', ['session' => $session->id, 'element' => $element->id], false)
            : null;

        return $this->storedState($session, $element)->withContext(
            $audioUrl,
            max(0, $this->maxReplacements() - (int) ($session->state['replacements'] ?? 0)),
        );
    }

    /** The element's entry of `state.elements` and its `state.pairs` block. */
    private function storedState(PracticeSession $session, SnapshotElement $element): ElementState
    {
        $stored = $session->state['elements'][$element->id] ?? null;
        $extra = $session->state['pairs'][$element->id] ?? [];

        return ElementState::fromStored(is_array($stored) ? $stored : null, is_array($extra) ? $extra : []);
    }

    /**
     * The summary of a finished session (docs/16 §6.4).
     */
    private function summary(PracticeSession $session, Snapshot $snapshot, PracticeModeHandler $handler, Learner $learner): SummaryView
    {
        if ($session->mode->isTimed()) {
            return $this->timedSummary($session, $learner);
        }

        $typos = 0;
        $mistakes = [];
        foreach ($snapshot->elements as $element) {
            $state = $this->storedState($session, $element);
            if ($state->verdict === Verdict::Typo) {
                $typos++;
            }
            if (! $state->isMistake()) {
                continue;
            }

            // A round of pairs is stored "correct" (its last match is), yet every word of its `wrong_left` is a mistake.
            $verdict = $element->isPairsRound() ? Verdict::Wrong : ($state->verdict ?? Verdict::Wrong);
            foreach ($handler->mistakeLabel($element, $state, $session->locale) as $row) {
                $mistakes[] = [
                    'element_id' => $element->id,
                    'kind' => $element->kind,
                    'label' => $row['label'],
                    'your_answer' => $row['your_answer'],
                    'verdict' => $verdict->value,
                ];
            }
        }

        $finishedAt = $session->finished_at ?? $session->started_at;

        return new SummaryView(
            total: $session->total,
            answered: $session->answered,
            correctFirst: $session->correct_first,
            typos: $typos,
            hints: $session->hints,
            mismatches: $session->mode === PracticeMode::Pairs ? $session->mismatches : null,
            durationMs: max(0, ($finishedAt->getTimestamp() - $session->started_at->getTimestamp()) * 1000),
            finishReason: ($session->finish_reason ?? FinishReason::Completed)->value,
            retryAvailable: $this->retryAvailable($session, $learner),
            mistakes: $mistakes,
            rating: $this->rating($session),
        );
    }

    /**
     * The summary of a timed game (docs/16 §6.4): the score, the seconds actually played (from the start of the clock to its end, or to
     * the last round if that came first; a penalty ate its share), the best score NOW (one statement) and whether THIS game set it
     * (written at the finish). No list of mistakes, no retry.
     */
    private function timedSummary(PracticeSession $session, Learner $learner): SummaryView
    {
        $timed = (array) ($session->state['timed'] ?? []);
        $started = isset($timed['started_at']) && is_string($timed['started_at']) ? CarbonImmutable::parse($timed['started_at']) : null;
        $end = $session->finished_at ?? $session->started_at;
        if ($session->deadline_at !== null && $session->deadline_at->lt($end)) {
            $end = $session->deadline_at;
        }
        $played = $started === null ? 0 : max(0, $end->getTimestampMs() - $started->getTimestampMs());

        return new SummaryView(
            total: $session->total,
            answered: $session->answered,
            correctFirst: $session->correct_first,
            typos: 0,
            hints: 0,
            mismatches: $session->mismatches,
            durationMs: $played,
            finishReason: ($session->finish_reason ?? FinishReason::Completed)->value,
            retryAvailable: false,
            mistakes: [],
            score: $session->score,
            bestScore: $this->records->best($learner->id, $session->mode)?->best_score,
            isRecord: ($timed['is_record'] ?? false) === true,
            rating: $this->rating($session),
        );
    }

    /**
     * The `rating` block of the summary from the columns the finish wrote (docs/44 §3.2): no statement. A session the rules do not pay (a
     * retry, dropped before its end) says so whatever it earned.
     *
     * @return array{earned: int, week: int|null, month: int|null, reason: string}|null
     */
    private function rating(PracticeSession $session): ?array
    {
        $paid = $session->retry_of_session_id === null
            && ($session->finish_reason === FinishReason::Completed || $session->finish_reason === FinishReason::TimeOver);

        return SummaryView::rating($session->rating_earned, $session->rating_week, $session->rating_month, $paid);
    }

    private function timedSeconds(): int
    {
        return max(1, (int) config('practice.solo.pairs_timed.seconds'));
    }

    private function penaltyMs(): int
    {
        return max(0, (int) config('practice.solo.pairs_timed.mismatch_penalty_ms'));
    }

    private function graceMs(): int
    {
        return max(0, (int) config('practice.solo.pairs_timed.grace_ms'));
    }

    private function ttlHours(): int
    {
        return max(1, (int) config('practice.solo.session_ttl_hours'));
    }

    private function maxReplacements(): int
    {
        return max(0, (int) config('practice.solo.dictation.max_replacements'));
    }
}
