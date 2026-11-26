<?php

namespace App\Domains\Deals\Data;

use Carbon\CarbonInterface;

final readonly class ReservePropertyData
{
    public function __construct(
        public int $propertyId,
        public int $customerId,
        public CarbonInterface $expiresAt,
        public string $reason,
        public string $depositAmount = '0.00',
        public ?int $dealId = null,
    ) {}
}
