<?php

namespace App\Domains\Customers\Data;

use App\Domains\Properties\Models\Listing;

final readonly class AgentMatchItemData
{
    public function __construct(
        public BuyerListingMatchData $match,
        public Listing $listing,
    ) {}
}
