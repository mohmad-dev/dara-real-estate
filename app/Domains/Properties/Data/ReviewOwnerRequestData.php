<?php

namespace App\Domains\Properties\Data;

final readonly class ReviewOwnerRequestData
{
    public function __construct(
        public bool $approved,
        public ?string $reviewNotes = null,
        public bool $publishListingOnApproval = false,
    ) {}
}
