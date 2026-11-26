<?php

namespace App\Domains\Properties\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class ListingPublished
{
    use Dispatchable;

    public function __construct(
        public int $listingId,
        public int $propertyId,
    ) {}
}
