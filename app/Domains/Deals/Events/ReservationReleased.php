<?php

namespace App\Domains\Deals\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ReservationReleased
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $reservationId,
        public readonly int $propertyId,
        public readonly string $resultingReservationStatus,
    ) {}
}
