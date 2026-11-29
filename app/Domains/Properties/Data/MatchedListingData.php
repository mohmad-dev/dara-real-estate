<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Models\Listing;

final readonly class MatchedListingData
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public Listing $listing,
        public int $matchPercent,
        public bool $isExact,
        public array $reasons,
    ) {}
}
