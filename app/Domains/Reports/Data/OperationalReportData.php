<?php

namespace App\Domains\Reports\Data;

final readonly class OperationalReportData
{
    public function __construct(
        public int $totalProperties,
        public int $availableProperties,
        public int $reservedProperties,
        public int $pendingVerificationProperties,
        public int $verificationDueProperties,
        public int $publishedListings,
        public int $pendingOwnerRequests,
        public int $openInquiries,
        public int $scheduledViewings,
        public int $completedViewings,
        public int $activeReservations,
        public int $openDeals,
        public int $completedDeals,
        public int $lostDeals,
    ) {}
}
