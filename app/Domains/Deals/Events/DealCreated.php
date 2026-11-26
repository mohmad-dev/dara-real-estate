<?php

namespace App\Domains\Deals\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class DealCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $dealId,
        public readonly string $code,
        public readonly int $propertyId,
        public readonly int $customerId,
    ) {}
}
