<?php

namespace App\Domains\Customers\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CustomerCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $customerId,
        public readonly ?int $assignedAgentId,
        public readonly string $source,
    ) {}
}
