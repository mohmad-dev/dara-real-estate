<?php

namespace App\Domains\Properties\Policies;

use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::PropertiesViewAny->value);
    }

    public function view(User $actor, Property $property): bool
    {
        if (! $actor->can(PermissionName::PropertiesViewAny->value)) {
            return false;
        }

        if ($actor->can(PermissionName::PropertiesApprove->value) || $actor->can(PermissionName::FinanceViewAny->value)) {
            return true;
        }

        if ($property->assigned_agent_id === $actor->getKey() || $property->submitted_by_user_id === $actor->getKey()) {
            return true;
        }

        return $property->listings()
            ->where('publication_status', PublicationStatus::Published->value)
            ->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::PropertiesCreate->value);
    }

    public function update(User $actor, Property $property): bool
    {
        if ($actor->can(PermissionName::PropertiesApprove->value)) {
            return true;
        }

        return $actor->can(PermissionName::PropertiesUpdate->value)
            && ($property->assigned_agent_id === $actor->getKey() || $property->submitted_by_user_id === $actor->getKey());
    }

    public function approve(User $actor, Property $property): bool
    {
        return $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function verify(User $actor, Property $property): bool
    {
        if ($actor->can(PermissionName::PropertiesVerify->value)) {
            return true;
        }

        return $actor->can(PermissionName::PropertiesUpdate->value)
            && $property->assigned_agent_id === $actor->getKey();
    }

    public function viewPrivateMedia(User $actor, Property $property): bool
    {
        if ($actor->can(PermissionName::PropertiesApprove->value) || $actor->can(PermissionName::FinanceViewAny->value)) {
            return true;
        }

        return $actor->can(PermissionName::PropertiesUpdate->value)
            && ($property->assigned_agent_id === $actor->getKey() || $property->submitted_by_user_id === $actor->getKey());
    }
}
