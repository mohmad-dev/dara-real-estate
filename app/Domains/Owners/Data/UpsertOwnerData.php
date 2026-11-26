<?php

namespace App\Domains\Owners\Data;

use App\Domains\Owners\Enums\OwnerType;

final readonly class UpsertOwnerData
{
    public function __construct(
        public string $name,
        public string $phone,
        public OwnerType $ownerType = OwnerType::Individual,
        public ?string $secondaryPhone = null,
        public ?string $notes = null,
        public ?int $assignedAgentId = null,
    ) {}
}
