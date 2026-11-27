<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;

final readonly class UpdatePropertyData
{
    /**
     * @param  array<string, mixed>  $features
     */
    public function __construct(
        public int $expectedVersion,
        public PropertySourceType $sourceType,
        public int $locationId,
        public PropertyCategory $category,
        public string $areaSqm,
        public FinishingStatus $finishingStatus,
        public string $titleAr,
        public ?string $descriptionAr = null,
        public ?string $addressDetailsAr = null,
        public ?int $roomsCount = null,
        public ?int $bathroomsCount = null,
        public ?int $floorNumber = null,
        public ?int $totalFloors = null,
        public array $features = [],
        public ?int $ownerId = null,
        public ?int $externalBrokerId = null,
        public ?int $projectId = null,
        public ?int $assignedAgentId = null,
        public ?string $listingAgreementRef = null,
        public ?string $internalNotes = null,
        public bool $ownerAuthorizesSaleWhileRented = false,
        public ?string $leaseEndDate = null,
        public ?string $currentMonthlyRent = null,
        public ?bool $tenantVacatesOnSale = null,
        public ?string $leaseTermsSummary = null,
        public ?string $latitude = null,
        public ?string $longitude = null,
    ) {}
}
