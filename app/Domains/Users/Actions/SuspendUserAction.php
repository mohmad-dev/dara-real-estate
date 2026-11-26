<?php

namespace App\Domains\Users\Actions;

use App\Domains\Users\Data\SuspendUserData;
use App\Domains\Users\Enums\UserStatus;
use App\Domains\Users\Events\UserSuspended;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

final class SuspendUserAction
{
    public function execute(User $target, SuspendUserData $data, User $actor): User
    {
        Gate::forUser($actor)->authorize('suspend', $target);

        DB::transaction(function () use ($target, $data, $actor): void {
            $target->forceFill([
                'status' => UserStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => $data->reason,
                'remember_token' => Str::random(60),
            ])->save();

            // Terminate every active session and API token immediately.
            DB::table('sessions')->where('user_id', $target->getKey())->delete();
            $target->tokens()->delete();

            // Revoke direct permissions; roles stay so the account can be reactivated.
            $target->syncPermissions([]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            activity()
                ->performedOn($target)
                ->causedBy($actor)
                ->event('suspended')
                ->withProperties(['reason' => $data->reason])
                ->log('suspended');
        });

        UserSuspended::dispatch((int) $target->getKey(), (int) $actor->getKey(), $data->reason);

        return $target;
    }
}
