<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Notifications\Data\RegisterDeviceTokenData;
use App\Domains\Notifications\Models\UserDeviceToken;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class RegisterDeviceTokenAction
{
    /**
     * @var list<string>
     */
    private const ALLOWED_PLATFORMS = ['android', 'ios', 'web'];

    public function execute(RegisterDeviceTokenData $data, User $actor): UserDeviceToken
    {
        $platform = strtolower(trim($data->platform));
        if (! in_array($platform, self::ALLOWED_PLATFORMS, true)) {
            throw new InvalidArgumentException('Unsupported device token platform.');
        }

        $token = trim($data->token);
        if ($token === '') {
            throw new InvalidArgumentException('Device token cannot be empty.');
        }

        /** @var UserDeviceToken */
        return UserDeviceToken::query()->updateOrCreate(
            [
                'user_id' => $actor->getKey(),
                'token' => $token,
            ],
            [
                'platform' => $platform,
                'device_name' => $data->deviceName !== null ? Str::limit(trim($data->deviceName), 120, '') : null,
                'last_seen_at' => now(),
            ],
        );
    }
}
