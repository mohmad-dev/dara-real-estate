<?php

namespace App\Domains\Viewings\Policies;

use App\Domains\Users\Enums\PermissionName;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;

class ViewingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::ViewingsViewAny->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function view(User $actor, Viewing $viewing): bool
    {
        if (
            $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::CustomersRevealPhone->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::ViewingsViewAny->value)
            && $viewing->agent_id === $actor->getKey();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::ViewingsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Viewing $viewing): bool
    {
        if (
            $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::CustomersRevealPhone->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::ViewingsManage->value)
            && $viewing->agent_id === $actor->getKey();
    }
}
