<?php

namespace App\Domains\Reports\Data;

final readonly class OwnerPortalDashboardData
{
    /**
     * @param  list<OwnerPortalPropertySummaryData>  $properties
     * @param  list<array{
     *   tracking_code: string,
     *   request_type: string,
     *   request_type_label: string,
     *   status: string,
     *   status_label: string,
     *   property_code: ?string,
     *   review_notes: ?string,
     *   created_at: string
     * }>  $requests
     */
    public function __construct(
        public int $ownerId,
        public string $ownerName,
        public string $maskedPhone,
        public int $totalProperties,
        public int $publishedListingsCount,
        public int $totalViewingsCount,
        public int $totalInquiriesCount,
        public int $pendingRequestsCount,
        public array $properties,
        public array $requests,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'owner' => [
                'id' => $this->ownerId,
                'name' => $this->ownerName,
                'masked_phone' => $this->maskedPhone,
            ],
            'stats' => [
                'total_properties' => $this->totalProperties,
                'published_listings' => $this->publishedListingsCount,
                'total_viewings' => $this->totalViewingsCount,
                'total_inquiries' => $this->totalInquiriesCount,
                'pending_requests' => $this->pendingRequestsCount,
            ],
            'properties' => array_map(
                static fn (OwnerPortalPropertySummaryData $property): array => $property->toArray(),
                $this->properties,
            ),
            'requests' => $this->requests,
        ];
    }
}
