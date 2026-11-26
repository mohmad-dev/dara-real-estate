<?php

namespace App\Domains\Owners\Data;

final readonly class SaveExternalBrokerData
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $companyName = null,
        public bool $isActive = true,
        public ?string $notes = null,
    ) {}
}
