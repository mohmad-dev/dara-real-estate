<?php

namespace App\Domains\Deals\Data;

use App\Domains\Deals\Enums\DealStatus;

final readonly class TransitionDealStatusData
{
    public function __construct(
        public DealStatus $status,
        public int $expectedVersion,
        public ?string $agreedPrice = null,
        public ?string $lostReason = null,
    ) {}
}
