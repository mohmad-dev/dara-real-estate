<?php

namespace App\Domains\Owners\Policies;

use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class CommissionAgreementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
            || $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::BrokersManage->value)
            || $actor->can(PermissionName::OwnersViewAny->value);
    }

    public function view(User $actor, CommissionAgreement $agreement): bool
    {
        if (
            $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
            || $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::BrokersManage->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::OwnersViewAny->value)
            && $agreement->party_type === AgreementPartyType::StaffAgent
            && $agreement->party_id === $actor->getKey();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::FinanceManage->value)
            || $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::BrokersManage->value);
    }

    public function update(User $actor, CommissionAgreement $agreement): bool
    {
        return false;
    }
}
