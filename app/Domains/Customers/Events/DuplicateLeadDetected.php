<?php

namespace App\Domains\Customers\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class DuplicateLeadDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $existingCustomerId,
        public readonly ?int $existingAgentId,
        public readonly ?int $attemptedByUserId,
    ) {}
}
