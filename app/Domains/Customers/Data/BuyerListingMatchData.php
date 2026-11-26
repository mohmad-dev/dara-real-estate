<?php

namespace App\Domains\Customers\Data;

final readonly class BuyerListingMatchData
{
    /**
     * @param  list<string>  $matchedCriteria
     */
    public function __construct(
        public int $customerId,
        public string $customerName,
        public string $customerMaskedPhone,
        public ?int $assignedAgentId,
        public int $listingId,
        public int $propertyId,
        public string $propertyCode,
        public string $propertyTitleAr,
        public string $askingPrice,
        public int $score,
        public array $matchedCriteria,
    ) {}
}
