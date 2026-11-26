<?php

namespace App\Domains\Finance\Policies;

use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class LedgerEntryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
            || $actor->can(PermissionName::ReportsViewOwn->value);
    }

    public function view(User $actor, LedgerEntry $entry): bool
    {
        if (
            $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
        ) {
            return true;
        }

        return $actor->can(PermissionName::ReportsViewOwn->value)
            && $entry->entry_type === LedgerEntryType::AgentCommissionPayable
            && $entry->party_type === LedgerPartyType::User
            && $entry->party_id === $actor->getKey();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::FinanceManage->value);
    }

    public function recordPayment(User $actor, LedgerEntry $entry): bool
    {
        return $actor->can(PermissionName::FinanceManage->value);
    }

    public function void(User $actor, LedgerEntry $entry): bool
    {
        return $actor->can(PermissionName::FinanceManage->value);
    }
}
