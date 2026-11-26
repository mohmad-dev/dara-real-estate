<?php

namespace App\Domains\Properties\Data;

final readonly class AuthenticateOwnerPortalData
{
    public function __construct(
        public string $ownerPhone,
        public string $referenceCode,
        public ?string $deviceName = null,
    ) {}
}
