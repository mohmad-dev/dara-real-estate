<?php

namespace App\Domains\Viewings\Data;

use App\Domains\Customers\Enums\ContactChannel;

final readonly class RequestViewingData
{
    public function __construct(
        public int $propertyId,
        public string $customerName,
        public string $customerPhone,
        public ?int $listingId = null,
        public ?string $preferredDate = null,
        public ?string $message = null,
        public ContactChannel $preferredContactChannel = ContactChannel::Phone,
        public bool $contactConsentGranted = true,
        public bool $marketingConsentGranted = false,
        public string $privacyNoticeVersion = 'v1',
        public ?string $sourceIp = null,
    ) {}
}
