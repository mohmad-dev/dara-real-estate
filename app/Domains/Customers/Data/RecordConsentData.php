<?php

namespace App\Domains\Customers\Data;

use App\Domains\Customers\Enums\ConsentPurpose;

final readonly class RecordConsentData
{
    public function __construct(
        public string $phone,
        public ConsentPurpose $purpose,
        public bool $granted,
        public string $privacyNoticeVersion = 'v1',
        public ?int $customerId = null,
        public ?int $ownerId = null,
        public ?string $sourceIp = null,
    ) {}
}
