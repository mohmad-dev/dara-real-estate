<?php

namespace App\Domains\Deals\Policies;

use App\Domains\Deals\Models\Reservation;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::ReservationsManage->value)
            || $actor->can(PermissionName::DealsViewAny->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value);
    }

    public function view(User $actor, Reservation $reservation): bool
    {
        if (
            $actor->can(PermissionName::ReservationsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::DealsViewAny->value)
            && ($reservation->created_by_user_id === $actor->getKey()
                || $reservation->deal?->assigned_agent_id === $actor->getKey());
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::ReservationsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function manage(User $actor, Reservation $reservation): bool
    {
        return $actor->can(PermissionName::ReservationsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value);
    }
}
