<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;

final readonly class ReviewPropertyData
{
    public function __construct(
        public ReviewStatus $status,
        public ?string $rejectionReason = null,
        public VerificationMethod $verificationMethod = VerificationMethod::DocumentCheck,
        public ?string $notes = null,
    ) {}
}
