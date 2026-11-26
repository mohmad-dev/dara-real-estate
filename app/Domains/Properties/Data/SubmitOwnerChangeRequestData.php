<?php

namespace App\Domains\Properties\Data;

use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Enums\OfferType;

final readonly class SubmitOwnerChangeRequestData
{
    public function __construct(
        public string $ownerPhone,
        public string $propertyCode,
        public OwnerRequestType $requestType,
        public ?string $newAskingPrice = null,
        public ?OfferType $offerType = null,
        public ?string $newTitleAr = null,
        public ?string $newDescriptionAr = null,
        public ?string $notes = null,
    ) {}
}
