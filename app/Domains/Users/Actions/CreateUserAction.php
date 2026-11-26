<?php

namespace App\Domains\Users\Actions;

use App\Domains\Users\Data\CreateUserData;
use App\Domains\Users\Enums\UserStatus;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateUserAction
{
    public function execute(CreateUserData $data, ?User $actor = null): User
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('create', User::class);
        }

        return DB::transaction(function () use ($data, $actor): User {
            $attributes = [
                'name' => $data->name,
                'email' => $data->email,
                'password' => $data->password,
                'status' => UserStatus::Active,
            ];

            if ($data->phone !== null && $data->phone !== '') {
                $attributes['phone_encrypted'] = PhoneCipher::normalize($data->phone);
                $attributes['phone_hash'] = PhoneCipher::hash($data->phone);
            }

            $user = User::create($attributes);
            $user->syncRoles([$data->role->value]);

            activity()
                ->performedOn($user)
                ->causedBy($actor)
                ->event('role_assigned')
                ->withProperties(['role' => $data->role->value])
                ->log('role_assigned');

            return $user;
        });
    }
}
