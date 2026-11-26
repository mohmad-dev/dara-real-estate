<?php

namespace App\Domains\Owners\Policies;

use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class ExternalBrokerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::BrokersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value);
    }

    public function view(User $actor, ExternalBroker $broker): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::BrokersManage->value);
    }

    public function update(User $actor, ExternalBroker $broker): bool
    {
        return $actor->can(PermissionName::BrokersManage->value);
    }
}
