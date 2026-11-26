<?php

namespace App\Domains\Finance\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LedgerEntryCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $ledgerEntryId,
        public readonly string $entryType,
        public readonly string $direction,
        public readonly string $totalAmount,
    ) {}
}
