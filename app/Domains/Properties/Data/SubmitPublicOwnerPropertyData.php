<?php

namespace App\Domains\Properties\Data;

use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class SubmitPublicOwnerPropertyData
{
    /**
     * @param  array<int, UploadedFile|string>  $photos
     */
    public function __construct(
        public string $ownerName,
        public string $ownerPhone,
        public int $locationId,
        public PropertyCategory $category,
        public string $areaSqm,
        public FinishingStatus $finishingStatus,
        public string $titleAr,
        public OfferType $offerType,
        public string $askingPrice,
        public OwnerType $ownerType = OwnerType::Individual,
        public ?string $ownerSecondaryPhone = null,
        public ?string $descriptionAr = null,
        public ?string $addressDetailsAr = null,
        public ?int $roomsCount = null,
        public ?int $bathroomsCount = null,
        public ?int $floorNumber = null,
        public ?int $totalFloors = null,
        public ?RentPeriod $rentPeriod = null,
        public bool $acceptsCash = true,
        public ?string $cashPrice = null,
        public bool $acceptsInstallments = false,
        public bool $isNegotiable = false,
        public bool $ownerConsentGranted = true,
        public bool $marketingConsentGranted = false,
        public string $privacyNoticeVersion = 'v1',
        public ?string $sourceIp = null,
        public array $photos = [],
    ) {}
}
