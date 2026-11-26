<?php

namespace App\Domains\Owners\Data;

use App\Domains\Owners\Enums\OwnerRequestType;

final readonly class CreateOwnerRequestData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public int $ownerId,
        public int $propertyId,
        public OwnerRequestType $requestType,
        public array $payload = [],
        public ?int $listingId = null,
    ) {}
}
