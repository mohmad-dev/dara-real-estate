<?php

namespace App\Domains\Properties\Data;

use App\Domains\Owners\Models\Owner;
use Carbon\CarbonImmutable;

final readonly class OwnerPortalSessionData
{
    public function __construct(
        public string $plainToken,
        public Owner $owner,
        public CarbonImmutable $expiresAt,
    ) {}
}
