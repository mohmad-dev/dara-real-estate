<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\RentPeriod;

final readonly class SaveListingData
{
    public function __construct(
        public OfferType $offerType,
        public string $askingPrice,
        public bool $acceptsCash = true,
        public ?string $cashPrice = null,
        public bool $acceptsInstallments = false,
        public ?RentPeriod $rentPeriod = null,
        public bool $isNegotiable = false,
        public bool $disclosesActiveTenancy = false,
        public ?string $tenancyDisclosureSummary = null,
        public ?int $expectedVersion = null,
    ) {}
}
