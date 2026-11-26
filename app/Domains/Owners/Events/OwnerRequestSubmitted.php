<?php

namespace App\Domains\Owners\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class OwnerRequestSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $ownerRequestId,
        public readonly string $trackingCode,
        public readonly int $ownerId,
        public readonly int $propertyId,
        public readonly string $requestType,
    ) {}
}
