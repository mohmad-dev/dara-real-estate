<?php

namespace App\Domains\Customers\Data;

final readonly class ExportCustomersData
{
    public function __construct(
        public string $reason,
        public bool $includeUnmaskedPhones = false,
    ) {}
}
