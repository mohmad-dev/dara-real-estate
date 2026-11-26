<?php

namespace App\Domains\Properties\Policies;

use App\Domains\Properties\Models\Project;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::PropertiesViewAny->value);
    }

    public function view(User $actor, Project $project): bool
    {
        return $actor->can(PermissionName::PropertiesViewAny->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::PropertiesApprove->value);
    }

    public function update(User $actor, Project $project): bool
    {
        return $actor->can(PermissionName::PropertiesApprove->value);
    }
}
