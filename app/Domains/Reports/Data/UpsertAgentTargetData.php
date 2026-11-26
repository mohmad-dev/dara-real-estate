<?php

namespace App\Domains\Reports\Data;

use Carbon\CarbonInterface;

final readonly class UpsertAgentTargetData
{
    public function __construct(
        public int $userId,
        public CarbonInterface $periodMonth,
        public int $targetViewings,
        public int $targetDeals,
        public string $targetSalesVolume,
        public ?string $notes = null,
    ) {}
}
