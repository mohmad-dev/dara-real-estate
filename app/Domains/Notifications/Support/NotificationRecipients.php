<?php

namespace App\Domains\Notifications\Support;

use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Deals\Models\Deal;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Users\Enums\UserStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Support\Collection;

final class NotificationRecipients
{
    /**
     * @return Collection<int, User>
     */
    public function forInquiry(Inquiry $inquiry): Collection
    {
        $ids = array_filter([
            $inquiry->assigned_agent_id,
            $inquiry->customer?->assigned_agent_id,
            $inquiry->property?->assigned_agent_id,
        ]);

        if ($ids !== []) {
            $assigned = $this->activeUsersByIds($ids);
            if ($assigned->isNotEmpty()) {
                return $assigned;
            }
        }

        return $this->activeUsersWithAnyPermission([
            PermissionName::CustomersRevealPhone->value,
            PermissionName::PropertiesApprove->value,
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    public function forViewing(Viewing $viewing): Collection
    {
        $assigned = $this->activeUsersByIds([$viewing->agent_id]);
        if ($assigned->isNotEmpty()) {
            return $assigned;
        }

        return $this->activeUsersWithAnyPermission([
            PermissionName::PropertiesApprove->value,
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    public function forDeal(Deal $deal): Collection
    {
        $direct = $this->activeUsersByIds([$deal->assigned_agent_id]);
        $managers = $this->activeUsersWithAnyPermission([
            PermissionName::DealsManage->value,
        ]);

        return $direct->merge($managers)->unique('id')->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function forListingPriceUpdate(Property $property): Collection
    {
        $ids = array_filter([
            $property->assigned_agent_id,
            $property->submitted_by_user_id,
        ]);

        $direct = $this->activeUsersByIds($ids);
        $approvers = $this->activeUsersWithAnyPermission([
            PermissionName::PropertiesApprove->value,
        ]);

        return $direct->merge($approvers)->unique('id')->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function forOwnerRequest(OwnerRequest $request, ?Property $property): Collection
    {
        $ids = array_filter([
            $property?->assigned_agent_id,
        ]);

        $direct = $this->activeUsersByIds($ids);
        $reviewers = $this->activeUsersWithAnyPermission([
            PermissionName::OwnersManage->value,
            PermissionName::PropertiesApprove->value,
        ]);

        return $direct->merge($reviewers)->unique('id')->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function forVerificationReminder(Property $property): Collection
    {
        $ids = array_filter([
            $property->assigned_agent_id,
            $property->submitted_by_user_id,
        ]);

        if ($ids !== []) {
            $assigned = $this->activeUsersByIds($ids);
            if ($assigned->isNotEmpty()) {
                return $assigned;
            }
        }

        return $this->activeUsersWithAnyPermission([
            PermissionName::PropertiesVerify->value,
            PermissionName::PropertiesApprove->value,
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    public function forFollowUpReminder(CustomerInteraction $interaction): Collection
    {
        $ids = array_filter([
            $interaction->customer?->assigned_agent_id,
            $interaction->user_id,
        ]);

        return $this->activeUsersByIds($ids)->take(1);
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, User>
     */
    private function activeUsersByIds(array $ids): Collection
    {
        $cleanIds = array_values(array_unique(array_filter(array_map(static fn ($id): int => (int) $id, $ids), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return collect();
        }

        return User::query()
            ->where('status', UserStatus::Active->value)
            ->whereIn('id', $cleanIds)
            ->get();
    }

    /**
     * @param  list<string>  $permissions
     * @return Collection<int, User>
     */
    private function activeUsersWithAnyPermission(array $permissions): Collection
    {
        if ($permissions === []) {
            return collect();
        }

        return User::query()
            ->where('status', UserStatus::Active->value)
            ->permission($permissions)
            ->get()
            ->unique('id')
            ->values();
    }
}
