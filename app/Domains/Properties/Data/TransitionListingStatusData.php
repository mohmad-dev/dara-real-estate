<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\PublicationStatus;

final readonly class TransitionListingStatusData
{
    public function __construct(
        public PublicationStatus $targetStatus,
        public int $expectedVersion,
        public ?string $reason = null,
    ) {}
}
