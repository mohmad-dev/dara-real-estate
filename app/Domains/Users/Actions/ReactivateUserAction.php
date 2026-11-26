<?php

namespace App\Domains\Users\Actions;

use App\Domains\Users\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReactivateUserAction
{
    public function execute(User $target, User $actor): User
    {
        Gate::forUser($actor)->authorize('reactivate', $target);

        return DB::transaction(function () use ($target, $actor): User {
            $target->forceFill([
                'status' => UserStatus::Active,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            activity()
                ->performedOn($target)
                ->causedBy($actor)
                ->event('reactivated')
                ->log('reactivated');

            return $target;
        });
    }
}
