<?php

declare(strict_types=1);

namespace App\Domain\Organizations\Services;

use App\Domain\Organizations\Enums\MemberStatus;
use App\Domain\Organizations\Enums\OrganizationRole;
use App\Models\Assignment;
use App\Models\ClassCaravan;
use App\Models\ExamSession;
use App\Models\GroupMember;
use App\Models\Learner;
use App\Models\Organization;
use App\Models\OrganizationInvite;
use App\Models\OrganizationMember;
use App\Models\OrganizationMemberInvitation;
use App\Models\OrganizationUser;
use App\Models\TelegramGroup;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What a staff user sees inside ONE organization of the `/org` cabinet (docs/13 §6.3).
 *
 * Every query here is bound to the organization passed in — never to "the current tenant" read
 * from global state — so the resources, the policies, the dashboard and the bot's `/org` all use
 * the same rule and the rule is testable without a Filament request:
 *
 *  - `owner`   — everything of the organization;
 *  - `teacher` — only the groups of the organization they are assigned to (`teacher_groups`),
 *                the learners active in those groups, no invites / staff / billing / settings.
 *
 * A user who is not staff of the organization gets a query that matches nothing (`whereRaw('0 = 1')`
 * is spelled as `whereKey([])` here): the panel's tenant check (`canAccessTenant`) already stops
 * such a user with a 404, this is the belt to that braces.
 *
 * Two inputs are read once per request and kept in {@see OrgRequestMemo}: the role of the user in the
 * organization and the ids of the groups they may see there. The policies ask for them on every row of a
 * list and every action on it (docs/20 §4: 14 role lookups per row before), so the per-row checks
 * (`canSee*`) are answered from memory and from relations already loaded by the list query — never with
 * a query of their own.
 */
#[Scoped]
final class OrgTenantScope
{
    public function __construct(private readonly OrgRequestMemo $memo) {}

    /** The role of the user in the organization (`null` = not staff there); one query per request. */
    public function role(User $user, Organization|int $organization): ?OrganizationRole
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->memo->remember("role:{$user->id}:{$organizationId}", function () use ($user, $organizationId): ?OrganizationRole {
            $role = OrganizationUser::query()
                ->where('organization_id', $organizationId)
                ->where('user_id', $user->id)
                ->value('role');

            return is_string($role) ? OrganizationRole::tryFrom($role) : null;
        });
    }

    public function isOwner(User $user, Organization $organization): bool
    {
        return $this->role($user, $organization) === OrganizationRole::Owner;
    }

    public function isStaff(User $user, Organization $organization): bool
    {
        return $this->role($user, $organization) !== null;
    }

    /**
     * Groups of the organization visible to the user.
     *
     * @return Builder<TelegramGroup>
     */
    public function groups(User $user, Organization $organization): Builder
    {
        $query = TelegramGroup::query()->where('telegram_groups.organization_id', $organization->id);

        return match ($this->role($user, $organization)) {
            OrganizationRole::Owner => $query,
            OrganizationRole::Teacher => $query->whereIn('telegram_groups.id', $this->teacherGroupIds($user, $organization)),
            null => $query->whereKey([]),
        };
    }

    /**
     * Ids of the organization's groups the user may see: for a teacher — those they are assigned to
     * (`teacher_groups`); for an owner — every group currently linked to the organization; for anyone
     * else — none. One query per request (OrgRequestMemo); the group's link is checked here, so an
     * assignment of a group that was unlinked or moved since is not "ours" any more.
     *
     * @return list<int>
     */
    public function teacherGroupIds(User $user, Organization $organization): array
    {
        $role = $this->role($user, $organization);

        if ($role === null) {
            return [];
        }

        return $this->memo->remember("groups:{$user->id}:{$organization->id}", function () use ($user, $organization, $role): array {
            $query = TelegramGroup::query()->where('telegram_groups.organization_id', $organization->id);

            if ($role !== OrganizationRole::Owner) {
                $query->whereIn('telegram_groups.id', fn ($sub) => $sub
                    ->select('telegram_group_id')
                    ->from('teacher_groups')
                    ->where('user_id', $user->id));
            }

            /** @var list<int> $ids */
            $ids = $query->orderBy('telegram_groups.id')->pluck('telegram_groups.id')->map(fn ($id): int => (int) $id)->values()->all();

            return $ids;
        });
    }

    /**
     * Membership rows of the organization visible to the user: owner — every row (present and past memberships; the resource
     * filters by status itself); teacher — the active memberships of learners who are active in one of the teacher's groups.
     * Invitations are not memberships and are never here ({@see self::memberInvitations()}).
     *
     * @return Builder<OrganizationMember>
     */
    public function members(User $user, Organization $organization): Builder
    {
        $query = OrganizationMember::query()->where('organization_members.organization_id', $organization->id);

        return match ($this->role($user, $organization)) {
            OrganizationRole::Owner => $query,
            OrganizationRole::Teacher => $query
                ->where('organization_members.status', MemberStatus::Active->value)
                ->whereIn('organization_members.learner_id', $this->groupLearnerIdsSubquery($user, $organization)),
            null => $query->whereKey([]),
        };
    }

    /**
     * Invitations of learners by the staff (`organization_member_invitations`, review finding B1): owner only — a teacher invites
     * nobody and sees no invitation. The rows carry what the staff typed and when; nothing about the learner.
     *
     * @return Builder<OrganizationMemberInvitation>
     */
    public function memberInvitations(User $user, Organization $organization): Builder
    {
        $query = OrganizationMemberInvitation::query()->where('organization_member_invitations.organization_id', $organization->id);

        return $this->isOwner($user, $organization) ? $query : $query->whereKey([]);
    }

    /**
     * Learners the user may see: active members of the organization (owner) or active members
     * who are also active in one of the teacher's groups (teacher).
     *
     * @return Builder<Learner>
     */
    public function learners(User $user, Organization $organization): Builder
    {
        $query = Learner::query();

        if ($this->role($user, $organization) === null) {
            return $query->whereKey([]);
        }

        $query->whereIn('learners.id', fn ($sub) => $sub
            ->select('learner_id')
            ->from('organization_members')
            ->where('organization_id', $organization->id)
            ->where('status', MemberStatus::Active->value));

        if ($this->role($user, $organization) === OrganizationRole::Teacher) {
            $query->whereIn('learners.id', $this->groupLearnerIdsSubquery($user, $organization));
        }

        return $query;
    }

    /**
     * Invite codes: owner only.
     *
     * @return Builder<OrganizationInvite>
     */
    public function invites(User $user, Organization $organization): Builder
    {
        $query = OrganizationInvite::query()->where('organization_invites.organization_id', $organization->id);

        return $this->isOwner($user, $organization) ? $query : $query->whereKey([]);
    }

    /**
     * Staff rows: owner only.
     *
     * @return Builder<OrganizationUser>
     */
    public function staff(User $user, Organization $organization): Builder
    {
        $query = OrganizationUser::query()->where('organization_users.organization_id', $organization->id);

        return $this->isOwner($user, $organization) ? $query : $query->whereKey([]);
    }

    /**
     * Assignments of the organization visible to the user: owner — all; teacher — only those of
     * their own groups (a group is theirs through `teacher_groups`).
     *
     * @return Builder<Assignment>
     */
    public function assignments(User $user, Organization $organization): Builder
    {
        $query = Assignment::query()->where('assignments.organization_id', $organization->id)->inLinkedGroup();

        return match ($this->role($user, $organization)) {
            OrganizationRole::Owner => $query,
            OrganizationRole::Teacher => $query->whereIn('assignments.telegram_group_id', $this->teacherGroupIds($user, $organization)),
            null => $query->whereKey([]),
        };
    }

    /**
     * Whether the user may see this assignment (same rule as assignments()). No query of its own: the
     * group must be among the ones the user sees (owner — the organization's linked groups, so a group
     * unlinked / moved to another center since is not ours any more; teacher — their own).
     */
    public function canSeeAssignment(User $user, Organization $organization, Assignment $assignment): bool
    {
        if ($assignment->organization_id !== $organization->id) {
            return false;
        }

        return in_array($assignment->telegram_group_id, $this->teacherGroupIds($user, $organization), true);
    }

    /**
     * Group exams (`exam_sessions`, mode `group_exam`) of the groups the user sees in the organization: owner - every linked group of the
     * center, teacher - their own. A personal mock has no group and is never listed; a group unlinked or moved since is not ours any more.
     *
     * @return Builder<ExamSession>
     */
    public function exams(User $user, Organization $organization): Builder
    {
        return ExamSession::query()
            ->where('exam_sessions.mode', ExamSession::MODE_GROUP_EXAM)
            ->whereIn('exam_sessions.telegram_group_id', $this->teacherGroupIds($user, $organization));
    }

    /** Whether the user may see this exam (same rule as exams()); no query of its own. */
    public function canSeeExam(User $user, Organization $organization, ExamSession $exam): bool
    {
        return $exam->mode === ExamSession::MODE_GROUP_EXAM
            && in_array($exam->telegram_group_id, $this->teacherGroupIds($user, $organization), true);
    }

    /**
     * Class caravans (docs/18 §12.10, G2.9b) of the organization visible to the user: the caravans of the groups they see - owner: every
     * linked group of the center; teacher: their own groups (`teacher_groups`). A group unlinked or moved to another center since the
     * caravan started is not ours any more.
     *
     * @return Builder<ClassCaravan>
     */
    public function classCaravans(User $user, Organization $organization): Builder
    {
        return ClassCaravan::query()
            ->where('class_caravans.organization_id', $organization->id)
            ->whereIn('class_caravans.telegram_group_id', $this->teacherGroupIds($user, $organization));
    }

    /** Whether the user may see this caravan (same rule as classCaravans()); no query of its own. */
    public function canSeeClassCaravan(User $user, Organization $organization, ClassCaravan $caravan): bool
    {
        return $caravan->organization_id === $organization->id
            && in_array($caravan->telegram_group_id, $this->teacherGroupIds($user, $organization), true);
    }

    /**
     * Ids of the groups the user may start and cancel a class caravan in: the groups they see AND teach (`teacher_groups`) - the rule of
     * `ClassCaravanService` (a teacher of the group or an admin of the platform). For a teacher of the center that is all of their groups;
     * an owner who is not assigned to a group sees its caravans and cannot run them. One query per request (OrgRequestMemo).
     *
     * @return list<int>
     */
    public function caravanGroupIds(User $user, Organization $organization): array
    {
        $visible = $this->teacherGroupIds($user, $organization);

        if ($visible === [] || ! $user->is_active) {
            return [];
        }

        return $this->memo->remember("caravan_groups:{$user->id}:{$organization->id}", function () use ($user, $visible): array {
            /** @var list<int> $ids */
            $ids = DB::table('teacher_groups')
                ->where('user_id', $user->id)
                ->whereIn('telegram_group_id', $visible)
                ->orderBy('telegram_group_id')
                ->pluck('telegram_group_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();

            return $ids;
        });
    }

    /** Whether the user may see this group (same rule as groups()). */
    public function canSeeGroup(User $user, Organization $organization, TelegramGroup $group): bool
    {
        if ($group->organization_id !== $organization->id) {
            return false;
        }

        return match ($this->role($user, $organization)) {
            OrganizationRole::Owner => true,
            OrganizationRole::Teacher => in_array((int) $group->id, $this->teacherGroupIds($user, $organization), true),
            null => false,
        };
    }

    /**
     * Whether the user may see this membership row. An owner: every row of the organization. A teacher: the row of a learner
     * who is active in one of their groups - read from `learner.activeGroupMemberships` when the list query loaded it
     * (MemberResource does), with one query otherwise (a single record page). The one difference from members(): a row whose
     * learner is soft-deleted is no teacher's (as `learners()` lists none of them), while members() still lists it - the
     * learner's group membership stays active.
     */
    public function canSeeMember(User $user, Organization $organization, OrganizationMember $member): bool
    {
        if ($member->organization_id !== $organization->id) {
            return false;
        }

        return match ($this->role($user, $organization)) {
            OrganizationRole::Owner => true,
            OrganizationRole::Teacher => $member->isActive() && $this->learnerInTeacherGroups($user, $organization, $member),
            null => false,
        };
    }

    /** Whether the user may see this learner (same rule as learners()). */
    public function canSeeLearner(User $user, Organization $organization, Learner $learner): bool
    {
        return $this->learners($user, $organization)->whereKey($learner->id)->exists();
    }

    private function learnerInTeacherGroups(User $user, Organization $organization, OrganizationMember $member): bool
    {
        $groupIds = $this->teacherGroupIds($user, $organization);

        if ($groupIds === []) {
            return false;
        }

        if ($member->relationLoaded('learner')) {
            $learner = $member->learner;

            // The learner was loaded and is not there (soft-deleted), or is there trashed (loaded `withTrashed`). Not a teacher's
            // to see (`learners()` never lists them), and not a query per row either.
            if ($learner === null || $learner->trashed()) {
                return false;
            }

            if ($learner->relationLoaded('activeGroupMemberships')) {
                return $learner->activeGroupMemberships->contains(
                    fn (GroupMember $membership): bool => in_array((int) $membership->telegram_group_id, $groupIds, true),
                );
            }
        }

        // The memberships are not loaded (a single record page): the same answer from one query. The learner must be alive
        // here too - `whereHas` carries the soft-delete scope - or a deleted learner would be the teacher's on this path only.
        return GroupMember::query()
            ->whereHas('learner')
            ->where('learner_id', $member->learner_id)
            ->where('status', 'active')
            ->whereIn('telegram_group_id', $groupIds)
            ->exists();
    }

    /**
     * Learners active (`group_members.status = active`) in one of the teacher's groups of the organization.
     *
     * @return \Closure(\Illuminate\Database\Query\Builder): void
     */
    private function groupLearnerIdsSubquery(User $user, Organization $organization): \Closure
    {
        $groupIds = $this->teacherGroupIds($user, $organization);

        return function ($sub) use ($groupIds): void {
            $sub->select('learner_id')
                ->from('group_members')
                ->where('status', 'active')
                ->whereIn('telegram_group_id', $groupIds);
        };
    }
}
