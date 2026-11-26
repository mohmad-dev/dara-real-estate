<?php

namespace App\Domains\Properties\Policies;

use App\Domains\Properties\Models\Listing;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class ListingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::PropertiesViewAny->value);
    }

    public function view(User $actor, Listing $listing): bool
    {
        return $actor->can('view', $listing->property);
    }

    public function manage(User $actor, ?Listing $listing = null): bool
    {
        return $actor->can(PermissionName::ListingsManage->value);
    }
}
