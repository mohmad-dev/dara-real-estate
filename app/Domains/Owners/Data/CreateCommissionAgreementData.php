<?php

namespace App\Domains\Owners\Data;

use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;

final readonly class CreateCommissionAgreementData
{
    public function __construct(
        public AgreementPartyType $partyType,
        public int $partyId,
        public AgreementOfferType $offerType,
        public CommissionCalculationType $calculationType,
        public string $rateOrAmount,
        public string $effectiveFrom,
        public ?string $effectiveTo = null,
        public ?string $agentSplitPercent = null,
        public ?string $termsNotes = null,
    ) {}
}
