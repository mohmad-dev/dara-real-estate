<?php

namespace App\Domains\Owners\Policies;

use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class OwnerRequestPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::OwnersViewAny->value);
    }

    public function view(User $actor, OwnerRequest $ownerRequest): bool
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::OwnersViewAny->value)
            && $ownerRequest->owner?->assigned_agent_id === $actor->getKey();
    }

    public function review(User $actor, OwnerRequest $ownerRequest): bool
    {
        return $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }
}
