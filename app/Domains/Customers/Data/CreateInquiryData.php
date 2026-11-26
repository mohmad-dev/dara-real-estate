<?php

namespace App\Domains\Customers\Data;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryType;

final readonly class CreateInquiryData
{
    public function __construct(
        public string $customerName,
        public string $customerPhone,
        public InquiryType $inquiryType,
        public ?int $propertyId = null,
        public ?int $listingId = null,
        public ?string $preferredDate = null,
        public ?string $message = null,
        public ContactChannel $preferredContactChannel = ContactChannel::Phone,
        public ?CustomerSource $source = null,
        public bool $captureConsents = true,
        public bool $contactConsentGranted = true,
        public bool $marketingConsentGranted = false,
        public string $privacyNoticeVersion = 'v1',
        public ?string $sourceIp = null,
    ) {}
}
