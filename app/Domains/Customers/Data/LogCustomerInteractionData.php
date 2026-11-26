<?php

namespace App\Domains\Customers\Data;

use App\Domains\Customers\Enums\InteractionChannel;
use Carbon\CarbonInterface;

final readonly class LogCustomerInteractionData
{
    public function __construct(
        public int $customerId,
        public InteractionChannel $channel,
        public string $summary,
        public ?CarbonInterface $nextFollowUpAt = null,
    ) {}
}
