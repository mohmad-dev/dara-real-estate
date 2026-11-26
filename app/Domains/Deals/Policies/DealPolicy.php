<?php

namespace App\Domains\Deals\Policies;

use App\Domains\Deals\Models\Deal;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class DealPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::DealsViewAny->value)
            || $actor->can(PermissionName::DealsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value);
    }

    public function view(User $actor, Deal $deal): bool
    {
        if (
            $actor->can(PermissionName::DealsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::DealsViewAny->value)
            && $deal->assigned_agent_id === $actor->getKey();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::DealsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Deal $deal): bool
    {
        return $actor->can(PermissionName::DealsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }
}
