<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Models\Broadcast;
use App\Models\User;

/**
 * Announcements to the learners and the groups (docs/41): made, sent, stopped and read by an active platform admin only, as polls
 * ({@see PollPolicy}). Not in `/org`. Only a draft is deleted: a launched announcement is history (its totals, its audit records).
 */
final class BroadcastPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    /** The status page. */
    public function view(User $user, Broadcast $broadcast): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Broadcast $broadcast): bool
    {
        return $this->manage($user);
    }

    /** The test send, the launch and the stop (each also refused by its service when the status does not fit). */
    public function run(User $user, Broadcast $broadcast): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Broadcast $broadcast): bool
    {
        return $this->manage($user) && $broadcast->status === BroadcastStatus::Draft;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    private function manage(User $user): bool
    {
        return $user->is_active && $user->hasRole('admin');
    }
}
