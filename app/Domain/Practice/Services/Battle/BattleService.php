<?php

declare(strict_types=1);

namespace App\Domain\Practice\Services\Battle;

use App\Domain\Analytics\Enums\ProductEventName;
use App\Domain\Analytics\Services\ProductEventRecorder;
use App\Domain\Content\Services\CourseCatalogService;
use App\Domain\Engagement\Exceptions\FriendshipException;
use App\Domain\Engagement\Services\FriendshipService;
use App\Domain\Localization\Services\LocaleResolver;
use App\Domain\Practice\DTO\AudioFailureOutcome;
use App\Domain\Practice\DTO\BattleAnswerOutcome;
use App\Domain\Practice\DTO\CupBattlePlan;
use App\Domain\Practice\DTO\ElementState;
use App\Domain\Practice\DTO\LocaleSet;
use App\Domain\Practice\DTO\MaterialScope;
use App\Domain\Practice\DTO\ModeAvailability;
use App\Domain\Practice\DTO\Snapshot;
use App\Domain\Practice\Enums\BattleDmKind;
use App\Domain\Practice\Enums\BattleEndReason;
use App\Domain\Practice\Enums\BattlePhase;
use App\Domain\Practice\Enums\BattleRole;
use App\Domain\Practice\Enums\BattleStatus;
use App\Domain\Practice\Enums\PracticeMode;
use App\Domain\Practice\Exceptions\BattleException;
use App\Domain\Practice\Exceptions\PracticeException;
use App\Domain\Practice\Services\Modes\ModeRegistry;
use App\Domain\Practice\Services\PracticeAccess;
use App\Domain\Practice\Services\PracticeAudioService;
use App\Domain\Practice\Services\PracticeLimits;
use App\Domain\Practice\Services\PracticeMaterialService;
use App\Domain\Practice\Services\PracticeSnapshotBuilder;
use App\Domain\Practice\Support\SeededShuffle;
use App\Jobs\SendBattleDmJob;
use App\Models\Battle;
use App\Models\BattleAnswer;
use App\Models\BattleParticipant;
use App\Models\Course;
use App\Models\Learner;
use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * The actions of a 1-on-1 battle (docs/16 §1.3, §8): invite / accept / decline / cancel / ready / answer / surrender /
 * audioFailed. The reads are {@see BattleReader}'s, the clocks {@see BattleClock}'s.
 *
 * Everything that changes a match happens under `FOR UPDATE` of its `battles` row, in the order of docs/16 §9: the row ->
 * the two `battle_participants` of the match -> `battle_answers` -> the events after the commit. Nothing else is locked
 * (friendships, learners, courses are read before the transaction or inside it without a lock); Telegram is a job after
 * the commit. "One active battle per learner" is the unique `battle_participants.active_learner_id`: the invitation and
 * the acceptance write it and turn its violation into 409 `battle_busy` - two invitations by one learner, or one learner
 * accepting two invitations at once, are decided by the index, never by a check that could race (§8.2).
 *
 * Every action first lets the clock move the match (`advance`), so an expired invitation, a deadline that has passed or
 * an absent player are seen by whoever comes first - the player who acts included: the clock judges by the presence as it
 * was, and only a match that is still on takes the action as a heartbeat (`BattleClock::advanceThenTouch`, docs/16 §8.4),
 * so coming back after the grace loses (or closes a match both had left as `both_absent`) instead of winning by being first.
 * A refusal raised AFTER the lazy transition is returned out of the transaction and thrown after the commit, so the
 * transition is kept (the same net as PracticeSessionService).
 */
#[Scoped]
final class BattleService
{
    public function __construct(
        private readonly PracticeAccess $access,
        private readonly PracticeMaterialService $material,
        private readonly PracticeSnapshotBuilder $snapshots,
        private readonly ModeRegistry $modes,
        private readonly LocaleResolver $locales,
        private readonly FriendshipService $friendships,
        private readonly BattleFriends $friends,
        private readonly CourseCatalogService $catalog,
        private readonly PracticeAudioService $audio,
        private readonly BattleClock $clock,
        private readonly BattleSettings $settings,
        private readonly BattleReader $reader,
        private readonly ProductEventRecorder $events,
        private readonly PracticeLimits $limits,
    ) {}

    /**
     * Invites a friend (docs/16 §8.2). Outside the transaction: the access of both, the switches, the Free limit of the day
     * (docs/18 G1, {@see PracticeLimits}: a Free learner who has called `practice.free_limits.battles_per_day` battles today - a
     * rematch counts for the one who offers it - is refused 403 `practice_limit_reached` right after the switches), the
     * friendship, the course (published, not private) and the lesson, the snapshot of exactly `practice.battle.rounds` rounds for
     * the languages of both players. Inside: the place of the call is TAKEN under the lock of the challenger's row (Free only,
     * the first lock of the transaction; the friend's row is never locked), then the row and the two participants - the
     * challenger busy with the match (a violation of the unique `active_learner_id` is 409 `battle_busy` with the id of the match
     * that keeps them busy). After the commit: the event `battle.invited` and the DM to the friend.
     *
     * A rematch (`$rematchOf` - a battle of the learner that is over) needs no `$friendshipId`: the friend is the other player
     * of that battle, the mode, the course and the lesson are its own (what was sent for them is ignored); the snapshot is new.
     *
     * An invitation that CROSSES one that is open (the friend has invited me already: both pressed "Rematch" within seconds, or I
     * invite back instead of answering) is refused as `battle_busy` with the id of THAT invitation - I am its recipient, so the id
     * is mine to know, and the screen leads me into it to accept. The check runs right after the pair is known and BEFORE the Free
     * limit, so a learner at the limit is led into the friend's invitation rather than to a paywall. The unique `battles.open_pair`
     * ("one battle that is not over per pair") makes it atomic: two invitations that cross in the very same instant end with the
     * second INSERT refused by the index, whatever the gap; the check only spares the exception on the common path (docs/16 §8.2).
     *
     * A learner kept "busy" only by an invitation of their own that has run out (the sweeper has not come yet) is not refused: the
     * dead invitation is closed by the clock in a short transaction of its own and the invitation is tried once more (Ж1).
     *
     * @throws BattleException battle_disabled | battle_busy | battle_friend_no_access | not_friends | battle_material_unavailable |
     *                         battle_not_found (a rematch of a battle that is not the learner's) | battle_wrong_state (a rematch of a match still on)
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_mode_disabled | practice_limit_reached | course_not_found | lesson_not_found | lesson_not_in_course
     * @throws FriendshipException friendship_not_found
     */
    public function invite(
        Learner $by,
        ?int $friendshipId,
        PracticeMode $mode,
        string $courseSlug,
        ?int $lessonId,
        ?int $rematchOf,
        ?CarbonImmutable $now = null,
    ): Battle {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($by);
        $this->access->assertBattleEnabled();

        $source = $rematchOf === null ? null : $this->rematchSource($by, $rematchOf);
        if ($source !== null) {
            $mode = $source->mode;
        }
        if (! $mode->battleable()) {
            throw new LogicException("The mode {$mode->value} is not played in a battle."); // the request refuses it (422) before
        }
        $this->access->assertModeEnabled($mode);

        [$friend, $friendship] = $source === null
            ? $this->friends->byFriendship($by, $friendshipId ?? throw FriendshipException::notFound())
            : $this->friends->ofRematch($by, $source);
        // The friend's open invitation to me comes BEFORE the limit: a Free learner at the limit is led into it (409 battle_busy with
        // its id) instead of a paywall, and no row of mine is written either way. The unique `open_pair` below is still the guarantee.
        $this->assertNotCrossing($by, $friend, $now);
        $this->limits->assertBattleAllowed($by, $now);
        $this->access->assertFriendCanPractice($friend);

        [$course, $lesson] = $source === null
            ? $this->scopeOf($courseSlug, $lessonId)
            : $this->scopeOfRematch($source);

        $challengerLocale = $this->locales->forLearner($by);
        $opponentLocale = $this->locales->forLearner($friend);
        $locales = new LocaleSet([$challengerLocale, $opponentLocale]);
        // The seed exists before the material is read: a whole course is read over a sample chosen by it.
        $seed = SeededShuffle::newSeed();
        $snapshot = $this->snapshot($by, $mode, MaterialScope::forPlay($course, $lesson, null, $seed), $locales, $seed);

        $attributes = [
            'challenger_id' => $by->id,
            'opponent_id' => $friend->id,
            'friendship_id' => $friendship->id,
            'open_pair' => Battle::pairKey($by->id, $friend->id),
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'mode' => $mode,
            'status' => BattleStatus::Invited,
            'end_reason' => null,
            'snapshot' => $snapshot->toArray(),
            'current_round' => 0,
            'phase' => null,
            'invite_expires_at' => $now->addSeconds($this->settings->inviteTtlSeconds()),
            'rematch_of_id' => $source?->id,
            'state_version' => 0,
            'meta' => [],
        ];
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                return $this->transact(function () use ($by, $friend, $attributes, $challengerLocale, $opponentLocale, $source, $now): Battle|PracticeException {
                    // The challenger's row first (Free only): the refusal of the limit is returned and thrown after the commit.
                    $refusal = $this->limits->claimBattle($by, $now);
                    if ($refusal !== null) {
                        return $refusal;
                    }

                    // Stamped with the instant of the call - the one the limit of the day counts by (docs/18 G1) - not the clock of the
                    // INSERT: a call at 23:59:59 whose row is written after midnight belongs to the day it was made.
                    $battle = new Battle($attributes);
                    $battle->setCreatedAt($now)->setUpdatedAt($now)->save();

                    // Complete rows (the defaults of the columns written out): the caller shows the battle at once, from these two models.
                    $challengerRow = BattleParticipant::query()->create([
                        'battle_id' => $battle->id,
                        'learner_id' => $by->id,
                        'role' => BattleRole::Challenger,
                        'active_learner_id' => $by->id,
                        'ready_at' => null,
                        'last_seen_at' => null,
                        'surrendered_at' => null,
                        'score' => 0,
                        'locale' => $challengerLocale,
                    ]);
                    $opponentRow = BattleParticipant::query()->create([
                        'battle_id' => $battle->id,
                        'learner_id' => $friend->id,
                        'role' => BattleRole::Opponent,
                        'active_learner_id' => null,
                        'ready_at' => null,
                        'last_seen_at' => null,
                        'surrendered_at' => null,
                        'score' => 0,
                        'locale' => $opponentLocale,
                    ]);
                    $battle->setRelation('participants', new EloquentCollection([$challengerRow, $opponentRow]));

                    DB::afterCommit(function () use ($battle, $by, $source): void {
                        $this->events->record(ProductEventName::BattleInvited, [
                            'battle_id' => $battle->id,
                            'mode' => $battle->mode->value,
                            'course_id' => $battle->course_id,
                            'lesson_id' => $battle->lesson_id,
                            'rematch' => $source !== null,
                        ], learner: $by);
                        SendBattleDmJob::send(BattleDmKind::Invited, $battle->id);
                    });

                    return $battle;
                });
            } catch (UniqueConstraintViolationException) {
                // The database decided: either the challenger is busy with another match (active_learner_id), or the pair has a
                // battle that is not over (open_pair) - the friend's invitation to me landed first. A dead invitation of my own that
                // kept me busy has just been closed: once more.
                $busy = $this->busyWith($by, $now);
                if ($busy !== null) {
                    throw BattleException::busy($busy);
                }
                $crossing = $this->openBattleOfPair($by, $friend, $now);
                if ($crossing !== null) {
                    throw BattleException::busy($crossing);
                }
            }
        }

        throw new LogicException('Could not invite: the battles of the learner keep changing under us.');
    }

    /**
     * The invited friend accepts (docs/16 §8.2): the match becomes a `room`, both players are present from now. Idempotent
     * for a match that is on already (a double tap). The acceptance takes the learner's `active_learner_id`: busy with
     * another match -> 409 `battle_busy` (a dead invitation of their own is closed first and the acceptance tried once more, Ж1).
     * A friendship that ended in the meantime closes the invitation (`canceled`). The acceptance is a creation for both switches
     * (docs/16 §3.2): the battle and the mode must be on; and the challenger must still have the practice (`battle_friend_no_access`
     * otherwise - no room that would only close 30 s later).
     *
     * @throws BattleException battle_not_found | battle_not_recipient | battle_closed | battle_busy | battle_disabled | battle_friend_no_access
     * @throws PracticeException practice_unavailable | practice_pro_required | practice_mode_disabled
     */
    public function accept(Learner $by, int $battleId, ?CarbonImmutable $now = null): Battle
    {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($by);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                return $this->transact(function () use ($by, $battleId, $now): Battle|BattleException|PracticeException {
                    $battle = $this->lock($battleId, $by);
                    if ($battle === null) {
                        return BattleException::notFound();
                    }
                    $this->clock->advance($battle, $now);

                    if ($battle->status->isLive()) {
                        return $battle;
                    }
                    if ($battle->status->isTerminal()) {
                        return BattleException::closed($battle->end_reason);
                    }
                    if ($battle->opponent_id !== $by->id) {
                        return BattleException::notRecipient();
                    }
                    if (! $this->friendships->areFriends($battle->challenger_id, $battle->opponent_id)) {
                        $this->clock->close($battle, BattleEndReason::Canceled, $now);

                        return BattleException::closed(BattleEndReason::Canceled);
                    }
                    if (! $this->access->battleEnabled()) {
                        return BattleException::disabled();
                    }
                    if (! $battle->mode->isEnabled()) {
                        return PracticeException::modeDisabled($battle->mode);
                    }
                    $challenger = $battle->challenger;
                    if ($challenger === null || $challenger->blocked_at !== null || ! $this->access->state($challenger)->isAvailable()) {
                        return BattleException::friendNoAccess();
                    }

                    // The unique index decides: a violation (busy with another match) leaves the transaction and is a 409 below.
                    $me = $battle->participant($by->id);
                    $challenger = $battle->participant($battle->challenger_id);
                    DB::update(
                        'update battle_participants set active_learner_id = case when id = ? then ? else active_learner_id end,'
                        .' last_seen_at = ?, updated_at = ? where id in (?, ?)',
                        [$me->id, $by->id, $now, $now, $me->id, $challenger->id],
                    );
                    $me->active_learner_id = $by->id;
                    $me->last_seen_at = $now;
                    $challenger->last_seen_at = $now;

                    $battle->forceFill([
                        'status' => BattleStatus::Room,
                        'accepted_at' => $now,
                        'room_expires_at' => $now->addSeconds($this->settings->roomTtlSeconds()),
                        'state_version' => $battle->state_version + 1,
                    ])->save();

                    DB::afterCommit(fn () => $this->events->record(ProductEventName::BattleAccepted, ['battle_id' => $battle->id], learner: $battle->challenger));

                    return $battle;
                });
            } catch (UniqueConstraintViolationException) {
                $busy = $this->busyWith($by, $now);
                if ($busy !== null) {
                    throw BattleException::busy($busy);
                }
                // The dead invitation of my own that kept me busy has just been closed: once more.
            }
        }

        throw new LogicException('Could not accept: the battles of the learner keep changing under us.');
    }

    /**
     * The invited friend declines an invitation -> closed / declined.
     *
     * @throws BattleException battle_not_found | battle_closed | battle_wrong_state | battle_not_recipient
     */
    public function decline(Learner $by, int $battleId, ?CarbonImmutable $now = null): Battle
    {
        $now ??= CarbonImmutable::now();
        $this->access->assertCanPractice($by);

        return $this->transact(function () use ($by, $battleId, $now): Battle|BattleException {
            $battle = $this->lock($battleId, $by);
            if ($battle === null) {
                return BattleException::notFound();
            }
            $this->clock->advance($battle, $now);

            if ($battle->status->isTerminal()) {
                return BattleException::closed($battle->end_reason);
            }
            if ($battle->status !== BattleStatus::Invited) {
                return BattleException::wrongState($battle->status);
            }
            if ($battle->opponent_id !== $by->id) {
                return BattleException::notRecipient();
            }

            $this->clock->close($battle, BattleEndReason::Declined, $now);

            return $battle;
        });
    }

    /**
     * The challenger withdraws an invitation, or either player leaves the room / the countdown -> closed / canceled
     * (`meta.left` names the role that left a room). A match that is playing is left by `surrender`.
     *
     * @throws BattleException battle_not_found | battle_closed | battle_not_challenger | battle_wrong_state
     * @throws PracticeException practice_unavailable | practice_pro_required (not for the match of a cup duel)
     */
    public function cancel(Learner $by, int $battleId, ?CarbonImmutable $now = null): Battle
    {
        $now ??= CarbonImmutable::now();
        $denied = $this->deniedPractice($by);

        return $this->transact(function () use ($by, $battleId, $now, $denied): Battle|BattleException|PracticeException {
            $battle = $this->lock($battleId, $by);
            $refusal = $this->refusalOf($battle, $denied);
            if ($refusal !== null || $battle === null) {
                return $refusal ?? BattleException::notFound();
            }
            $this->clock->advance($battle, $now);

            if ($battle->status->isTerminal()) {
                return BattleException::closed($battle->end_reason);
            }
            if ($battle->status === BattleStatus::Invited) {
                if ($battle->challenger_id !== $by->id) {
                    return BattleException::notChallenger();
                }
                $this->clock->close($battle, BattleEndReason::Canceled, $now);

                return $battle;
            }
            if ($battle->status === BattleStatus::Playing) {
                return BattleException::wrongState($battle->status);
            }

            $this->clock->close($battle, BattleEndReason::Canceled, $now, [BattleClock::META_LEFT => $battle->participant($by->id)->role->value]);

            return $battle;
        });
    }

    /**
     * A player is ready (docs/16 §8.1, §10.3). A dictation first checks the five clips on the disk - a missing one voids the
     * match (`closed / voided`, `meta.voided_reason = audio_missing`). Both ready -> `countdown`: `starts_at = now + countdown_seconds`,
     * round 1 with its deadline `starts_at + round_seconds` (no phase before the match starts), the event `battle.started`.
     * Nothing changes for a repeated tap, or in a countdown / a game (both are ready there).
     *
     * @throws BattleException battle_not_found | battle_closed | battle_wrong_state (an invitation)
     */
    public function ready(Learner $by, int $battleId, ?CarbonImmutable $now = null): Battle
    {
        $now ??= CarbonImmutable::now();
        $denied = $this->deniedPractice($by);

        return $this->transact(function () use ($by, $battleId, $now, $denied): Battle|BattleException|PracticeException {
            $battle = $this->lock($battleId, $by);
            $refusal = $this->refusalOf($battle, $denied);
            if ($refusal !== null || $battle === null) {
                return $refusal ?? BattleException::notFound();
            }
            $me = $battle->participant($by->id);
            $this->clock->advanceThenTouch($battle, $me, $now);

            if ($battle->status->isTerminal()) {
                return BattleException::closed($battle->end_reason);
            }
            if ($battle->status === BattleStatus::Invited) {
                return BattleException::wrongState($battle->status);
            }
            if ($battle->status !== BattleStatus::Room || $me->ready_at !== null) {
                return $battle;
            }

            $snapshot = Snapshot::fromArray($battle->snapshot);
            $missing = $battle->mode === PracticeMode::Dictation ? $this->missingClip($snapshot) : null;
            if ($missing !== null) {
                $this->clock->close($battle, BattleEndReason::Voided, $now, [BattleClock::META_VOIDED_REASON => BattleClock::VOIDED_AUDIO_MISSING]);
                $this->recordAudioFailed($battle, $by, $missing, true);

                return $battle;
            }

            BattleParticipant::query()->whereKey($me->id)->update(['ready_at' => $now, 'updated_at' => $now]);
            $me->ready_at = $now;

            $other = $battle->participant($battle->otherId($by->id));
            if ($other->ready_at === null) {
                $battle->forceFill(['state_version' => $battle->state_version + 1])->save();

                return $battle;
            }

            $startsAt = $now->addSeconds($this->settings->countdownSeconds());
            $battle->forceFill([
                'status' => BattleStatus::Countdown,
                'starts_at' => $startsAt,
                'current_round' => 1,
                'phase' => null,
                'round_deadline_at' => $startsAt->addSeconds($this->settings->roundSeconds($battle->mode)),
                'phase_ends_at' => null,
                'state_version' => $battle->state_version + 1,
            ])->save();

            DB::afterCommit(fn () => $this->events->record(ProductEventName::BattleStarted, ['battle_id' => $battle->id, 'mode' => $battle->mode->value], learner: $battle->challenger));

            return $battle;
        });
    }

    /**
     * The final answer of a player to a round (docs/16 §8.5). Under the lock: the clock first; a repeated `request_id`
     * returns the stored verdict and points; then the round must be the current one (`round_not_open` for a later one or
     * during the countdown, `round_closed` for an earlier one, for a round in its reveal or past its deadline and grace); a
     * second answer to the round is 409 `answer_already_accepted` with the first one's verdict and points; the handler of
     * the mode validates the shape (422) and grades. The second answer of a round resolves it (the reveal begins, the scores
     * grow). The review is not returned here: it comes with the resolved round.
     *
     * @param  array<string, mixed>  $answer
     *
     * @throws BattleException battle_not_found | battle_closed | battle_wrong_state | round_not_open | round_closed
     * @throws PracticeException answer_already_accepted | invalid_answer_shape | unknown_element_id | practice_unavailable | practice_pro_required
     */
    public function answer(
        Learner $by,
        int $battleId,
        string $requestId,
        int $round,
        array $answer,
        ?CarbonImmutable $now = null,
    ): BattleAnswerOutcome {
        $now ??= CarbonImmutable::now();
        $denied = $this->deniedPractice($by);
        $requestId = strtolower($requestId);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                return $this->transact(function () use ($by, $battleId, $requestId, $round, $answer, $now, $denied): BattleAnswerOutcome|BattleException|PracticeException {
                    $battle = $this->lock($battleId, $by);
                    $refusal = $this->refusalOf($battle, $denied);
                    if ($refusal !== null || $battle === null) {
                        return $refusal ?? BattleException::notFound();
                    }
                    $me = $battle->participant($by->id);
                    $this->clock->advanceThenTouch($battle, $me, $now);

                    // One read for all three questions: a repeat of this request, my answer to the round, the opponent's.
                    $rows = $battle->status === BattleStatus::Playing || $battle->status->isTerminal()
                        ? $this->answersOf($battle, $by, $round, $requestId)
                        : new Collection;
                    $repeat = $rows->first(fn (BattleAnswer $row): bool => $row->learner_id === $by->id && $row->request_id === $requestId);
                    if ($repeat !== null) {
                        $resolved = $battle->status->isTerminal() || $repeat->round < $battle->current_round || $battle->phase !== BattlePhase::Answering;

                        return new BattleAnswerOutcome($repeat->verdict, $repeat->points, $repeat->accepted_at, $resolved, $this->reader->pollView($battle, $by, $now));
                    }

                    if ($battle->status->isTerminal()) {
                        return BattleException::closed($battle->end_reason);
                    }
                    if ($battle->status === BattleStatus::Countdown) {
                        return BattleException::roundNotOpen($round, null);
                    }
                    if ($battle->status !== BattleStatus::Playing) {
                        return BattleException::wrongState($battle->status);
                    }
                    if ($round > $battle->current_round) {
                        return BattleException::roundNotOpen($round, $battle->phase);
                    }
                    if ($round < $battle->current_round || ! $this->clock->acceptsAnswers($battle, $now)) {
                        return BattleException::roundClosed($round, $battle->phase);
                    }

                    $mine = $rows->first(fn (BattleAnswer $row): bool => $row->learner_id === $by->id && $row->round === $round);
                    if ($mine !== null) {
                        return PracticeException::answerAlreadyAccepted($mine->verdict, $mine->points);
                    }

                    $element = Snapshot::fromArray($battle->snapshot)->at($round - 1)
                        ?? throw new LogicException("Battle {$battle->id} has no element for round {$round}.");
                    try {
                        $graded = $this->modes->for($battle->mode)->grade($element, $answer, ElementState::open());
                    } catch (PracticeException $refused) {
                        return $refused;
                    }

                    // The column is a timestamp without fractions: what the first answer tells is what a repeat reads back.
                    $acceptedAt = $now->startOfSecond();
                    $row = BattleAnswer::query()->create([
                        'battle_id' => $battle->id,
                        'learner_id' => $by->id,
                        'round' => $round,
                        'request_id' => $requestId,
                        'payload' => $graded->normalizedAnswer,
                        'verdict' => $graded->verdict,
                        'points' => max(0, min($this->settings->roundPoints(), $graded->points)),
                        'accepted_at' => $acceptedAt,
                    ]);

                    $meta = $battle->meta;
                    $answered = is_array($meta[BattleClock::META_ANSWERED] ?? null) ? $meta[BattleClock::META_ANSWERED] : [];
                    $answered[$me->role->value] = $round;
                    $meta[BattleClock::META_ANSWERED] = $answered;
                    $battle->meta = $meta;

                    $theirs = $rows->first(fn (BattleAnswer $other): bool => $other->learner_id !== $by->id && $other->round === $round);
                    if ($theirs !== null) {
                        $this->clock->resolveRound($battle, $now, new Collection([$row, $theirs]));
                    } else {
                        $battle->forceFill(['state_version' => $battle->state_version + 1])->save();
                    }

                    return new BattleAnswerOutcome($row->verdict, $row->points, $acceptedAt, $theirs !== null, $this->reader->pollView($battle, $by, $now));
                });
            } catch (UniqueConstraintViolationException) {
                // The net of docs/16 §8.5: a row for this round or request landed between the read and the insert (it cannot
                // under the lock, yet the index is the truth) - read again and answer from what is there.
            }
        }

        throw new LogicException('Could not take the answer of the battle: the answers keep changing under us.');
    }

    /**
     * A player gives up in the countdown or the game -> finished / surrender, the opponent wins with the scores as they are.
     *
     * @throws BattleException battle_not_found | battle_closed | battle_wrong_state
     */
    public function surrender(Learner $by, int $battleId, ?CarbonImmutable $now = null): Battle
    {
        $now ??= CarbonImmutable::now();
        $denied = $this->deniedPractice($by);

        return $this->transact(function () use ($by, $battleId, $now, $denied): Battle|BattleException|PracticeException {
            $battle = $this->lock($battleId, $by);
            $refusal = $this->refusalOf($battle, $denied);
            if ($refusal !== null || $battle === null) {
                return $refusal ?? BattleException::notFound();
            }
            $me = $battle->participant($by->id);
            $this->clock->advanceThenTouch($battle, $me, $now);

            if ($battle->status->isTerminal()) {
                return BattleException::closed($battle->end_reason);
            }
            if ($battle->status !== BattleStatus::Countdown && $battle->status !== BattleStatus::Playing) {
                return BattleException::wrongState($battle->status);
            }

            BattleParticipant::query()->whereKey($me->id)->update(['surrendered_at' => $now, 'updated_at' => $now]);
            $me->surrendered_at = $now;
            $this->clock->finish($battle, BattleEndReason::Surrender, $battle->otherId($by->id), $now);

            return $battle;
        });
    }

    /**
     * A player reports a clip that does not play (docs/16 §10.3). The server looks at the file: missing -> the match is
     * voided (`closed / voided`, `meta.voided_reason = audio_missing`, `meta.audio_failed_by = role`) and `verified` is true;
     * there -> the trouble is local, the match goes on, `verified` is false. A repeated `request_id` answers the same.
     *
     * @throws BattleException battle_not_found | battle_closed | battle_wrong_state (an invitation)
     * @throws PracticeException unknown_element_id (not an element with audio of this match)
     */
    public function audioFailed(Learner $by, int $battleId, string $requestId, string $elementId, ?CarbonImmutable $now = null): AudioFailureOutcome
    {
        $now ??= CarbonImmutable::now();
        $denied = $this->deniedPractice($by);
        $requestId = strtolower($requestId);

        // The disk is asked BEFORE the transaction: on R2 it is a HEAD (or two), which must not run while the row of the match
        // is locked. The snapshot never changes after the invitation, so the clip of the locked row is the one probed here.
        $probe = $this->probeClip($by, $battleId, $requestId, $elementId, $denied);

        return $this->transact(function () use ($by, $battleId, $requestId, $elementId, $now, $probe, $denied): AudioFailureOutcome|BattleException|PracticeException {
            $battle = $this->lock($battleId, $by);
            $refusal = $this->refusalOf($battle, $denied);
            if ($refusal !== null || $battle === null) {
                return $refusal ?? BattleException::notFound();
            }
            $me = $battle->participant($by->id);
            $this->clock->advanceThenTouch($battle, $me, $now);

            $meta = $battle->meta;
            $reports = is_array($meta['audio_reports'] ?? null) ? $meta['audio_reports'] : [];
            if (array_key_exists($requestId, $reports)) {
                return new AudioFailureOutcome((bool) $reports[$requestId], $battle);
            }

            if ($battle->status->isTerminal()) {
                return BattleException::closed($battle->end_reason);
            }
            if ($battle->status === BattleStatus::Invited) {
                return BattleException::wrongState($battle->status);
            }

            $snapshot = Snapshot::fromArray($battle->snapshot);
            $clip = $this->audio->clipFor($snapshot, $elementId);
            if ($clip === null) {
                return PracticeException::unknownElementId();
            }

            // Missing only when the probe saw this very file missing; no probe or a failed look at the disk is "not confirmed".
            $verified = $probe !== null && $probe['disk'] === $clip->disk && $probe['path'] === $clip->path && $probe['missing'];
            $reports[$requestId] = $verified;
            $meta['audio_reports'] = array_slice($reports, -20, null, true);
            $battle->meta = $meta;

            if ($verified) {
                $this->clock->close($battle, BattleEndReason::Voided, $now, [
                    BattleClock::META_VOIDED_REASON => BattleClock::VOIDED_AUDIO_MISSING,
                    'audio_failed_by' => $me->role->value,
                ]);
            } else {
                $battle->save(); // the report only: nothing the players can see, the version stays
            }
            $this->recordAudioFailed($battle, $by, $snapshot->element($elementId)?->get('source'), $verified);

            return new AudioFailureOutcome($verified, $battle);
        });
    }

    // ------------------------------------------------------------------ the duel of a cup (docs/33 §5.7, D1)

    /**
     * The match of a duel of a cup, made ready BEFORE the transaction of the acceptance: no friendship, no Free limit, no access to the
     * practice of the players (the cup decides who may play - its participants; the rated duel is the same for Free and Pro, docs/29);
     * only the switches of the battle and of the mode, and the snapshot of exactly `practice.battle.rounds` rounds of the WHOLE course of
     * the cup in the languages of both players. Nothing is written.
     *
     * @throws BattleException battle_disabled | battle_material_unavailable
     * @throws PracticeException practice_mode_disabled
     */
    public function prepareForCup(Learner $challenger, Learner $opponent, PracticeMode $mode, Course $course): CupBattlePlan
    {
        if (! $mode->battleable()) {
            throw new LogicException("The mode {$mode->value} is not played in a battle.");
        }
        $this->access->assertBattleEnabled();
        $this->access->assertModeEnabled($mode);

        $challengerLocale = $this->locales->forLearner($challenger);
        $opponentLocale = $this->locales->forLearner($opponent);
        $seed = SeededShuffle::newSeed();
        $snapshot = $this->snapshot($challenger, $mode, MaterialScope::forPlay($course, null, null, $seed), new LocaleSet([$challengerLocale, $opponentLocale]), $seed);

        return new CupBattlePlan($challenger, $opponent, $mode, $course, $snapshot, $challengerLocale, $opponentLocale);
    }

    /**
     * Opens the match of a duel of a cup INSIDE the caller's transaction (the acceptance of the duel, docs/33 §5.7 step 4): the row goes
     * straight to `room` - the acceptance has happened - with BOTH players busy (`active_learner_id`) and the pair's `open_pair`; the room
     * lives `room_ttl_seconds`, and the presence counts from now for both (the challenger must come, docs/33 §5.7). The battle knows its
     * duel (`cup_duel_id`): its end is scored by the cup ({@see BattleClock}). `$limitExempt` - a rated duel, not counted in the Free
     * limit (the caller claims the limit itself for a friendly one, under the challenger's row, before this).
     *
     * A player busy with another match, or a pair with a battle that is not over, is a violation of a unique index: the exception
     * leaves with the caller's transaction (rolled back, the slots of the duel with it) and the caller asks {@see busyBattleOf()} /
     * {@see openBattleOfPairOf()} what keeps them busy.
     *
     * @throws UniqueConstraintViolationException active_learner_id | open_pair
     */
    public function openForCup(CupBattlePlan $plan, int $cupDuelId, bool $limitExempt, CarbonImmutable $now): Battle
    {
        $challenger = $plan->challenger;
        $opponent = $plan->opponent;

        $battle = new Battle([
            'challenger_id' => $challenger->id,
            'opponent_id' => $opponent->id,
            'friendship_id' => null,
            'open_pair' => Battle::pairKey($challenger->id, $opponent->id),
            'course_id' => $plan->course->id,
            'lesson_id' => null,
            'mode' => $plan->mode,
            'status' => BattleStatus::Room,
            'end_reason' => null,
            'snapshot' => $plan->snapshot->toArray(),
            'current_round' => 0,
            'phase' => null,
            'invite_expires_at' => $now,
            'accepted_at' => $now,
            'room_expires_at' => $now->addSeconds($this->settings->roomTtlSeconds()),
            'rematch_of_id' => null,
            'cup_duel_id' => $cupDuelId,
            'limit_exempt' => $limitExempt,
            'state_version' => 1,
            'meta' => [],
        ]);
        $battle->setCreatedAt($now)->setUpdatedAt($now)->save();

        $rows = [];
        foreach ([[$challenger, BattleRole::Challenger, $plan->challengerLocale, null], [$opponent, BattleRole::Opponent, $plan->opponentLocale, $now]] as [$learner, $role, $locale, $seen]) {
            $rows[] = BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'learner_id' => $learner->id,
                'role' => $role,
                'active_learner_id' => $learner->id,
                'ready_at' => null,
                'last_seen_at' => $seen,
                'surrendered_at' => null,
                'score' => 0,
                'locale' => $locale,
            ]);
        }
        $battle->setRelation('participants', new EloquentCollection($rows));

        DB::afterCommit(fn () => $this->events->record(ProductEventName::BattleAccepted, ['battle_id' => $battle->id, 'cup_duel_id' => $cupDuelId], learner: $challenger));

        return $battle;
    }

    /**
     * The match the learner is busy with, after the clock has had its say (a due one is moved in a short transaction of its own); null
     * when nothing keeps them busy. For a caller whose insert hit `active_learner_id` (the duel of a cup), outside its transaction.
     */
    public function busyBattleOf(Learner $learner, ?CarbonImmutable $now = null): ?int
    {
        return $this->busyWith($learner, $now ?? CarbonImmutable::now());
    }

    /** The battle of the pair that is not over (`open_pair`), after the clock - the same for a caller whose insert hit `open_pair`. */
    public function openBattleOfPairOf(Learner $a, Learner $b, ?CarbonImmutable $now = null): ?int
    {
        return $this->openBattleOfPair($a, $b, $now ?? CarbonImmutable::now());
    }

    // ------------------------------------------------------------------ the pieces

    /**
     * The look at the file of a reported clip, without a lock: null when there is nothing to look at (no such match of the
     * learner, a match the learner is refused the practice for, a repeated report, an element without audio - the transaction
     * answers those). An error of the disk (R2 down, a timeout) counts as "the file is there": the report is then not confirmed and
     * the match goes on, never a 500.
     *
     * @return array{disk: string, path: string, missing: bool}|null
     */
    private function probeClip(Learner $by, int $battleId, string $requestId, string $elementId, ?PracticeException $denied): ?array
    {
        /** @var Battle|null $battle */
        $battle = Battle::query()->whereKey($battleId)->first(['id', 'challenger_id', 'opponent_id', 'cup_duel_id', 'snapshot', 'meta']);
        if ($battle === null || ! $battle->involves($by->id) || $this->refusalOf($battle, $denied) !== null) {
            return null;
        }
        $reports = $battle->meta['audio_reports'] ?? null;
        if (is_array($reports) && array_key_exists($requestId, $reports)) {
            return null;
        }

        $clip = $this->audio->clipFor(Snapshot::fromArray($battle->snapshot), $elementId);
        if ($clip === null) {
            return null;
        }

        try {
            $missing = ! $this->audio->hasFile($clip->disk, $clip->path);
        } catch (Throwable $e) {
            Log::warning('battle.audio_check_failed', ['battle_id' => $battleId, 'disk' => $clip->disk, 'exception' => $e::class]);
            $missing = false;
        }

        return ['disk' => $clip->disk, 'path' => $clip->path, 'missing' => $missing];
    }

    /**
     * The refusal of the practice for this learner (pilot, plan, switch), kept - not thrown - until the match is known: the match of a
     * duel of a cup is played by the participants of the cup whatever their access to the practice (docs/33 §11.9.1, docs/29: the rated
     * duel is the same for Free and Pro). No query for a learner who may practice.
     */
    private function deniedPractice(Learner $by): ?PracticeException
    {
        try {
            $this->access->assertCanPractice($by);
        } catch (PracticeException $e) {
            return $e;
        }

        return null;
    }

    /**
     * What a learner refused the practice gets for this match: nothing for the match of a cup duel (`cup_duel_id`), the refusal for
     * any other - and for a match that is not his or does not exist (the same 403 as before the match was read).
     */
    private function refusalOf(?Battle $battle, ?PracticeException $denied): ?PracticeException
    {
        if ($denied === null || ($battle !== null && $battle->cup_duel_id !== null)) {
            return null;
        }

        return $denied;
    }

    /**
     * The row under `FOR UPDATE` with its participants loaded fresh; null when there is no such battle of the learner (a
     * stranger's looks the same).
     */
    private function lock(int $battleId, Learner $by): ?Battle
    {
        /** @var Battle|null $battle */
        $battle = Battle::query()->whereKey($battleId)->lockForUpdate()->first();
        if ($battle === null || ! $battle->involves($by->id)) {
            return null;
        }
        $battle->load('participants');

        return $battle;
    }

    /**
     * Runs the work in a transaction; a refusal RETURNED by it is thrown after the commit, so a lazy transition the work made
     * (an expired invitation closed, a round resolved by its deadline) is kept.
     *
     * @template T
     *
     * @param  Closure(): (T|BattleException|PracticeException)  $work
     * @return T
     */
    private function transact(Closure $work): mixed
    {
        $outcome = DB::transaction($work);
        if ($outcome instanceof BattleException || $outcome instanceof PracticeException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * The answers that decide an answer of `$by` to `$round` in one read: every answer of the round (mine - a second answer;
     * the opponent's - the round is resolved with mine) and my row with this `request_id` (a repeat, whatever its round).
     *
     * @return Collection<int, BattleAnswer>
     */
    private function answersOf(Battle $battle, Learner $by, int $round, string $requestId): Collection
    {
        /** @var Collection<int, BattleAnswer> $rows */
        $rows = BattleAnswer::query()
            ->where('battle_id', $battle->id)
            ->where(function (Builder $query) use ($by, $round, $requestId): void {
                $query->where('round', $round)
                    ->orWhere(fn (Builder $mine) => $mine->where('learner_id', $by->id)->where('request_id', $requestId));
            })
            ->get();

        return $rows;
    }

    /**
     * The battle of the learner that is over, whose rematch is asked for.
     *
     * @throws BattleException battle_not_found | battle_wrong_state
     */
    private function rematchSource(Learner $by, int $battleId): Battle
    {
        /** @var Battle|null $source */
        $source = Battle::query()->whereKey($battleId)->first();
        if ($source === null || ! $source->involves($by->id)) {
            throw BattleException::notFound();
        }
        if (! $source->status->isTerminal()) {
            throw BattleException::wrongState($source->status);
        }

        return $source;
    }

    /** @return array{0: Course, 1: Lesson|null} */
    private function scopeOf(string $courseSlug, ?int $lessonId): array
    {
        $course = $this->material->courseForBattle($courseSlug);

        return [$course, $lessonId === null ? null : $this->material->lesson($course, $lessonId)];
    }

    /**
     * The course and the lesson of the battle a rematch repeats; they must still be playable.
     *
     * @return array{0: Course, 1: Lesson|null}
     */
    private function scopeOfRematch(Battle $source): array
    {
        $course = Course::query()->find($source->course_id);
        if ($course === null || ! $this->catalog->isAvailable($course)) {
            throw PracticeException::courseNotFound();
        }

        return [$course, $source->lesson_id === null ? null : $this->material->lesson($course, $source->lesson_id)];
    }

    /**
     * The snapshot of exactly `rounds` rounds for both languages. Too little material is 422 `battle_material_unavailable` with
     * the numbers (and the event `practice.not_enough_material` with `battle = true`).
     */
    private function snapshot(Learner $by, PracticeMode $mode, MaterialScope $scope, LocaleSet $locales, string $seed): Snapshot
    {
        $handler = $this->modes->for($mode);

        try {
            return $this->snapshots->withFullMaterialFallback($scope, function (MaterialScope $scope) use ($handler, $mode, $locales, $seed): Snapshot {
                $availability = $handler->availability($scope, null, $locales);
                if (! $availability->isAvailable) {
                    throw PracticeException::notEnoughMaterial($mode, $availability, $scope->course->slug, $scope->lesson?->id);
                }

                return $this->snapshots->build($mode, $scope, null, $locales, $this->settings->rounds(), strictSize: true, seed: $seed);
            });
        } catch (PracticeException $e) {
            if ($e->errorCode !== PracticeException::NOT_ENOUGH_MATERIAL) {
                throw $e;
            }

            $this->events->record(ProductEventName::PracticeNotEnoughMaterial, [
                'mode' => $mode->value,
                'course_id' => $scope->course->id,
                'lesson_id' => $scope->lesson?->id,
                'available' => (int) ($e->details['available'] ?? 0),
                'required' => (int) ($e->details['required'] ?? 0),
                'reason' => $e->details['reason'] ?? null,
                'battle' => true,
            ], learner: $by);

            $reason = $e->details['reason'] ?? null;

            throw BattleException::materialUnavailable(
                $mode,
                ModeAvailability::notEnough((int) ($e->details['available'] ?? 0), (int) ($e->details['required'] ?? 0), is_string($reason) ? $reason : ModeAvailability::REASON_NO_ITEMS),
                $scope->course->slug,
                $scope->lesson?->id,
            );
        }
    }

    /**
     * The source (`phrase` | `word`) of the first element of a dictation whose clip does not play; null when all five play. A word on
     * R2 is trusted by its path, a local clip is looked for on its disk ({@see PracticeAudioService::isPlayable()}, docs/26 §9.5).
     */
    private function missingClip(Snapshot $snapshot): ?string
    {
        foreach ($snapshot->elements as $element) {
            $clip = $this->audio->clipFor($snapshot, $element->id);
            if ($clip !== null && ! $this->audio->isPlayable($clip->disk, $clip->path)) {
                $source = $element->get('source');

                return is_string($source) ? $source : 'phrase';
            }
        }

        return null;
    }

    private function recordAudioFailed(Battle $battle, Learner $by, mixed $source, bool $verified): void
    {
        $props = [
            'battle_id' => $battle->id,
            'source' => is_string($source) ? $source : null,
            'reason' => $verified ? 'file_missing' : 'client_report',
            'verified' => $verified,
        ];
        DB::afterCommit(fn () => $this->events->record(ProductEventName::PracticeAudioFailed, $props, learner: $by));
    }

    /**
     * The friend's invitation to me that is open (not answered, not run out) makes mine a crossing one: neither of us could accept
     * without withdrawing their own. `battle_busy` with the id of the invitation to me - a match I am a player of, like every id
     * `battle_busy` carries. A courtesy check without a lock; the unique `open_pair` is what really decides (docs/16 §8.2).
     *
     * @throws BattleException battle_busy
     */
    private function assertNotCrossing(Learner $by, Learner $friend, CarbonImmutable $now): void
    {
        $open = Battle::query()
            ->where('challenger_id', $friend->id)
            ->where('opponent_id', $by->id)
            ->where('status', BattleStatus::Invited->value)
            ->where('invite_expires_at', '>', $now)
            ->orderByDesc('id')
            ->value('id');

        if ($open !== null) {
            throw BattleException::busy((int) $open);
        }
    }

    /**
     * The match that keeps the learner busy (the `details.battle_id` of 409 `battle_busy`) - after the clock has had its say: a match
     * that is due (an invitation of their own that ran out before the sweeper came) is moved in a short transaction of its own, and
     * when that lets the learner go, null is returned so that the caller may try once more (Ж1). Only on the path of a refusal.
     */
    private function busyWith(Learner $learner, CarbonImmutable $now): ?int
    {
        $id = $this->activeBattleIdOf($learner);

        return $id === null ? null : $this->afterTheClock($id, $now);
    }

    /**
     * The battle of the pair that is not over (the unique `open_pair`), if any - the friend's invitation to me that landed first; one
     * that has run out is closed by the clock the same way and does not count.
     */
    private function openBattleOfPair(Learner $by, Learner $friend, CarbonImmutable $now): ?int
    {
        $id = Battle::query()->where('open_pair', Battle::pairKey($by->id, $friend->id))->value('id');

        return $id === null ? null : $this->afterTheClock((int) $id, $now);
    }

    /**
     * The id of the battle if it is still not over once the clock has had its say: a transition that is due (an invitation that ran out
     * before the sweeper came, a room nobody is in any more) is made in a short transaction of its own; null when that ended it.
     */
    private function afterTheClock(int $battleId, CarbonImmutable $now): ?int
    {
        /** @var Battle|null $battle */
        $battle = Battle::query()->with('participants')->whereKey($battleId)->first();
        if ($battle === null) {
            return null;
        }
        if ($battle->status->isTerminal()) {
            return null;
        }
        if (! $this->clock->isDue($battle, $now)) {
            return $battleId;
        }

        $ended = DB::transaction(function () use ($battleId, $now): bool {
            /** @var Battle|null $locked */
            $locked = Battle::query()->whereKey($battleId)->lockForUpdate()->first();
            if ($locked === null) {
                return true;
            }
            $locked->load('participants');
            $this->clock->advance($locked, $now);

            return $locked->status->isTerminal();
        });

        return $ended ? null : $battleId;
    }

    /** The match the learner is busy with, if any. */
    private function activeBattleIdOf(Learner $learner): ?int
    {
        $id = BattleParticipant::query()->where('active_learner_id', $learner->id)->value('battle_id');

        return $id === null ? null : (int) $id;
    }
}
