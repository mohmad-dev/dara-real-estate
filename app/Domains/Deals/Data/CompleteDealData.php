<?php

namespace App\Domains\Deals\Data;

final readonly class CompleteDealData
{
    public function __construct(
        public int $expectedVersion,
        public ?string $agreedPrice = null,
        public ?string $notes = null,
    ) {}
}
