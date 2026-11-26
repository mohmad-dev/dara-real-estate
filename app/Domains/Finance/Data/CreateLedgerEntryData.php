<?php

namespace App\Domains\Finance\Data;

use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;

final readonly class CreateLedgerEntryData
{
    public function __construct(
        public LedgerEntryType $entryType,
        public LedgerDirection $direction,
        public string $description,
        public string $totalAmount,
        public ?int $dealId = null,
        public ?int $propertyId = null,
        public ?LedgerPartyType $partyType = null,
        public ?int $partyId = null,
        public ?string $dueDate = null,
    ) {}
}
