<?php

declare(strict_types=1);

namespace App\Domain\Administration\Services;

use App\Domain\Administration\Exceptions\OrganizationGroupLinkException;
use App\Domain\Organizations\Services\OrgGroupLinkService;
use App\Domain\Organizations\Services\TeacherGroupAssignments;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\TelegramGroup;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * Links / unlinks a Telegram group to an organization: an active group of an organization with a
 * live subscription gives its members sponsored Pro (docs/12 §5.1). The change goes through
 * Eloquent `save()` so `TelegramGroupObserver` drops the members' entitlement cache (§5.2); both
 * directions are audited (`organization.linked_group` / `organization.unlinked_group`).
 * Who may do it is decided by `OrganizationPolicy::update` at the call site (superadmin) or by
 * OrgGroupLinkService (owner of the center, after the `getChatMember` check). The row is read
 * without global scopes: inside the `/org` panel Filament's tenancy scope would hide a group that
 * is not yet the tenant's — the whole point of linking it. Unlinking also takes the group away from the center's
 * staff (`teacher_groups`), in the same transaction, and puts a group the center's link had activated back to `pending`.
 */
#[Scoped]
final class OrganizationGroupLinker
{
    public const ACTION_LINKED = 'organization.linked_group';

    public const ACTION_UNLINKED = 'organization.unlinked_group';

    public function __construct(private readonly TeacherGroupAssignments $assignments) {}

    /**
     * @throws OrganizationGroupLinkException the group already belongs to another organization (unlink it there first)
     */
    public function link(Organization $organization, TelegramGroup $group, User $by, ?string $ip = null): void
    {
        DB::transaction(function () use ($organization, $group, $by, $ip): void {
            /** @var TelegramGroup $current */
            $current = TelegramGroup::query()->withoutGlobalScopes()->whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($current->organization_id === $organization->id) {
                return;
            }

            if ($current->organization_id !== null) {
                throw OrganizationGroupLinkException::groupTaken();
            }

            $current->organization_id = $organization->id;
            $current->save();

            $this->audit(self::ACTION_LINKED, $organization, $current, $by, $ip);
        });
    }

    public function unlink(Organization $organization, TelegramGroup $group, User $by, ?string $ip = null): void
    {
        DB::transaction(function () use ($organization, $group, $by, $ip): void {
            /** @var TelegramGroup $current */
            $current = TelegramGroup::query()->withoutGlobalScopes()->whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($current->organization_id !== $organization->id) {
                return;
            }

            $current->organization_id = null;

            // A group the center's link activated (OrgGroupLinkService) goes back behind the platform's activation: without
            // the center nobody has vouched for it.
            $meta = $current->meta ?? [];
            if (($meta[OrgGroupLinkService::META_ACTIVATED_VIA] ?? null) === OrgGroupLinkService::ACTIVATED_VIA_ORG_LINK) {
                unset($meta[OrgGroupLinkService::META_ACTIVATED_VIA]);
                $current->meta = $meta;
                if ($current->status === 'active') {
                    $current->status = 'pending';
                }
            }

            $current->save();

            // The center's staff (the owner who linked the group included) stop teaching a group that left it.
            $this->assignments->detachStaffFromGroup($organization->id, $current->id);

            $this->audit(self::ACTION_UNLINKED, $organization, $current, $by, $ip);
        });
    }

    private function audit(string $action, Organization $organization, TelegramGroup $group, User $by, ?string $ip): void
    {
        AuditLog::create([
            'user_id' => $by->id,
            'action' => $action,
            'entity_type' => Organization::class,
            'entity_id' => $organization->id,
            'ip' => $ip,
            'meta' => ['telegram_group_id' => $group->id, 'chat_id' => $group->chat_id, 'title' => $group->title],
        ]);
    }
}
