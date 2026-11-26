<?php

namespace App\Domains\Customers\Data;

final readonly class RevealCustomerPhoneData
{
    public function __construct(
        public string $reason,
        public ?string $ipAddress = null,
    ) {}
}
