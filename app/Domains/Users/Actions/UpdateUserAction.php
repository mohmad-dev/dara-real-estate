<?php

namespace App\Domains\Users\Actions;

use App\Domains\Users\Data\UpdateUserData;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateUserAction
{
    public function execute(User $target, UpdateUserData $data, User $actor): User
    {
        Gate::forUser($actor)->authorize('update', $target);

        return DB::transaction(function () use ($target, $data, $actor): User {
            $target->fill([
                'name' => $data->name,
                'email' => $data->email,
            ]);

            if ($data->password !== null && $data->password !== '') {
                $target->password = $data->password;
            }

            if ($data->phone !== null && $data->phone !== '') {
                $target->phone_encrypted = PhoneCipher::normalize($data->phone);
                $target->phone_hash = PhoneCipher::hash($data->phone);
            }

            $target->save();

            $previousRole = $target->getRoleNames()->first();

            if ($previousRole !== $data->role->value) {
                $target->syncRoles([$data->role->value]);

                activity()
                    ->performedOn($target)
                    ->causedBy($actor)
                    ->event('role_changed')
                    ->withProperties(['from' => $previousRole, 'to' => $data->role->value])
                    ->log('role_changed');
            }

            return $target;
        });
    }
}
