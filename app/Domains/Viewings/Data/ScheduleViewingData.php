<?php

namespace App\Domains\Viewings\Data;

use Carbon\CarbonInterface;

final readonly class ScheduleViewingData
{
    public function __construct(
        public int $propertyId,
        public int $customerId,
        public CarbonInterface $scheduledAt,
        public ?int $listingId = null,
        public ?int $inquiryId = null,
        public ?int $agentId = null,
        public ?string $agentNotes = null,
    ) {}
}
