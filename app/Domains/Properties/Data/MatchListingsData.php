<?php

namespace App\Domains\Properties\Data;

final readonly class MatchListingsData
{
    public function __construct(
        public string $goal = 'buy',
        public ?int $maxBudget = null,
        public ?int $locationId = null,
        public int $limit = 3,
    ) {}
}
