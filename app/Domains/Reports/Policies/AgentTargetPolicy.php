<?php

namespace App\Domains\Reports\Policies;

use App\Domains\Reports\Models\AgentTarget;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class AgentTargetPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::ReportsViewOperational->value)
            || $actor->can(PermissionName::ReportsViewFinancial->value)
            || $actor->can(PermissionName::ReportsViewOwn->value);
    }

    public function view(User $actor, AgentTarget $target): bool
    {
        if (
            $actor->can(PermissionName::ReportsViewOperational->value)
            || $actor->can(PermissionName::ReportsViewFinancial->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::ReportsViewOwn->value)
            && $target->user_id === $actor->getKey();
    }

    public function upsert(User $actor): bool
    {
        return $actor->can(PermissionName::ReportsViewOperational->value)
            || $actor->can(PermissionName::ReportsViewFinancial->value);
    }
}
