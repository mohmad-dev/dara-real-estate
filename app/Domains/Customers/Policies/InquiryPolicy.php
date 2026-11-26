<?php

namespace App\Domains\Customers\Policies;

use App\Domains\Customers\Models\Inquiry;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class InquiryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::CustomersViewAny->value)
            || $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function view(User $actor, Inquiry $inquiry): bool
    {
        if (
            $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        if (! $actor->can(PermissionName::CustomersViewAny->value)) {
            return false;
        }

        $actorId = $actor->getKey();

        return $inquiry->assigned_agent_id === $actorId
            || $inquiry->customer?->assigned_agent_id === $actorId;
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::CustomersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Inquiry $inquiry): bool
    {
        return $this->view($actor, $inquiry)
            && ($actor->can(PermissionName::CustomersManage->value) || $actor->can(PermissionName::PropertiesApprove->value));
    }

    public function assign(User $actor, Inquiry $inquiry): bool
    {
        return $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }
}
