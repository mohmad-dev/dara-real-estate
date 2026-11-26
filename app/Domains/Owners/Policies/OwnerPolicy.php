<?php

namespace App\Domains\Owners\Policies;

use App\Domains\Owners\Models\Owner;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OwnerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::OwnersViewAny->value)
            || $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function view(User $actor, Owner $owner): bool
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return true;
        }

        if (! $actor->can(PermissionName::OwnersViewAny->value)) {
            return false;
        }

        return $this->isAssignedOrLinked($actor, $owner);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Owner $owner): bool
    {
        return $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function revealPhone(User $actor, Owner $owner): bool
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::OwnersViewAny->value)
            && $this->isAssignedOrLinked($actor, $owner);
    }

    public function logCommunication(User $actor, Owner $owner): bool
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::OwnersViewAny->value)
            && $this->isAssignedOrLinked($actor, $owner);
    }

    private function isAssignedOrLinked(User $actor, Owner $owner): bool
    {
        $actorId = $actor->getKey();

        if ($owner->assigned_agent_id === $actorId) {
            return true;
        }

        return DB::table('properties')
            ->where('owner_id', $owner->getKey())
            ->whereNull('deleted_at')
            ->where(static function ($query) use ($actorId): void {
                $query->where('assigned_agent_id', $actorId)
                    ->orWhere('submitted_by_user_id', $actorId);
            })
            ->exists();
    }
}
