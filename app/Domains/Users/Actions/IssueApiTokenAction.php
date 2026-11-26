<?php

namespace App\Domains\Users\Actions;

use App\Domains\Users\Data\IssueApiTokenData;
use App\Domains\Users\Data\IssuedApiTokenData;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Exceptions\AccountSuspendedException;
use App\Domains\Users\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class IssueApiTokenAction
{
    public function execute(IssueApiTokenData $data): IssuedApiTokenData
    {
        $normalizedEmail = mb_strtolower(trim($data->email));

        /** @var ?User $user */
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($user === null || ! Hash::check($data->password, (string) $user->password)) {
            throw new InvalidCredentialsException('Invalid credentials.');
        }

        if (! $user->isActive()) {
            throw new AccountSuspendedException('Account is suspended.');
        }

        if (! $user->hasAnyRole(UserRole::values())) {
            throw new InvalidCredentialsException('Account has no assigned staff role.');
        }

        $deviceName = trim($data->deviceName) !== '' ? mb_substr(trim($data->deviceName), 0, 100) : 'mobile-app';

        $plainTextToken = DB::transaction(function () use ($user, $deviceName): string {
            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            return $user->createToken($deviceName)->plainTextToken;
        });

        return new IssuedApiTokenData(
            token: $plainTextToken,
            user: $user->refresh(),
        );
    }
}
