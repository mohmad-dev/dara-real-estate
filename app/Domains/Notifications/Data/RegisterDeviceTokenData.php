<?php

namespace App\Domains\Notifications\Data;

final readonly class RegisterDeviceTokenData
{
    public function __construct(
        public string $platform,
        public string $token,
        public ?string $deviceName = null,
    ) {}
}
