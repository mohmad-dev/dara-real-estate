<?php

namespace App\Domains\Properties\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class ListingPriceUpdated
{
    use Dispatchable;

    public function __construct(
        public int $listingId,
        public int $propertyId,
        public string $previousPrice,
        public string $newPrice,
    ) {}
}
