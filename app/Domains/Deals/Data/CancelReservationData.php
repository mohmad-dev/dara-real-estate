<?php

namespace App\Domains\Deals\Data;

final readonly class CancelReservationData
{
    public function __construct(
        public string $reason,
    ) {}
}
