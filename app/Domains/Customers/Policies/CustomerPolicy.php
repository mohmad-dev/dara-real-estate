<?php

namespace App\Domains\Customers\Policies;

use App\Domains\Customers\Models\Customer;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::CustomersViewAny->value)
            || $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function view(User $actor, Customer $customer): bool
    {
        if (
            $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::CustomersViewAny->value)
            && $customer->assigned_agent_id === $actor->getKey();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::CustomersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Customer $customer): bool
    {
        if (
            $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::CustomersManage->value)
            && $customer->assigned_agent_id === $actor->getKey();
    }

    public function assign(User $actor, ?Customer $customer = null): bool
    {
        return $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function revealPhone(User $actor, Customer $customer): bool
    {
        return $actor->can(PermissionName::CustomersRevealPhone->value)
            && $this->view($actor, $customer);
    }

    public function export(User $actor): bool
    {
        return $actor->can(PermissionName::RecordsExport->value)
            && $this->viewAny($actor);
    }

    public function logInteraction(User $actor, Customer $customer): bool
    {
        return $this->view($actor, $customer)
            && ($actor->can(PermissionName::CustomersManage->value) || $actor->can(PermissionName::PropertiesApprove->value));
    }
}
