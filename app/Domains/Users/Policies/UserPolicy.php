<?php

namespace App\Domains\Users\Policies;

use App\Domains\Users\Enums\PermissionName;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::UsersViewAny->value);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can(PermissionName::UsersView->value) || $actor->is($target);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::UsersCreate->value);
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can(PermissionName::UsersUpdate->value);
    }

    public function suspend(User $actor, User $target): bool
    {
        return $actor->can(PermissionName::UsersSuspend->value)
            && ! $actor->is($target)
            && $target->isActive();
    }

    public function reactivate(User $actor, User $target): bool
    {
        return $actor->can(PermissionName::UsersSuspend->value) && $target->isSuspended();
    }
}
