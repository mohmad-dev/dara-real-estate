<?php

namespace App\Domains\Customers\Data;

final readonly class AssignCustomerData
{
    public function __construct(
        public ?int $assignedAgentId,
    ) {}
}
