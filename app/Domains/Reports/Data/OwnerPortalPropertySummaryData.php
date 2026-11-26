<?php

namespace App\Domains\Reports\Data;

final readonly class OwnerPortalPropertySummaryData
{
    /**
     * @param  list<array{
     *   id: int,
     *   offer_type: string,
     *   offer_type_label: string,
     *   status: string,
     *   status_label: string,
     *   asking_price: string,
     *   rent_period: ?string,
     *   is_public: bool
     * }>  $listings
     */
    public function __construct(
        public int $propertyId,
        public string $code,
        public string $titleAr,
        public string $locationNameAr,
        public string $category,
        public string $categoryLabel,
        public string $reviewStatus,
        public string $reviewStatusLabel,
        public string $availabilityStatus,
        public string $availabilityStatusLabel,
        public string $areaSqm,
        public int $viewingsCount,
        public int $inquiriesCount,
        public array $listings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'property_id' => $this->propertyId,
            'code' => $this->code,
            'title_ar' => $this->titleAr,
            'location_name_ar' => $this->locationNameAr,
            'category' => $this->category,
            'category_label' => $this->categoryLabel,
            'review_status' => $this->reviewStatus,
            'review_status_label' => $this->reviewStatusLabel,
            'availability_status' => $this->availabilityStatus,
            'availability_status_label' => $this->availabilityStatusLabel,
            'area_sqm' => $this->areaSqm,
            'viewings_count' => $this->viewingsCount,
            'inquiries_count' => $this->inquiriesCount,
            'listings' => $this->listings,
        ];
    }
}
