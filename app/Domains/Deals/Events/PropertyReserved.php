<?php

namespace App\Domains\Deals\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PropertyReserved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $reservationId,
        public readonly int $propertyId,
        public readonly int $customerId,
        public readonly string $expiresAt,
    ) {}
}
