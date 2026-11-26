<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;

final readonly class VerifyPropertyData
{
    public function __construct(
        public AvailabilityStatus $resultingStatus,
        public VerificationTrigger $triggerType,
        public VerificationMethod $method,
        public ?string $notes = null,
    ) {}
}
