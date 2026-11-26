<?php

namespace App\Domains\Properties\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class PropertySubmitted
{
    use Dispatchable;

    public function __construct(
        public int $propertyId,
        public string $code,
        public ?int $submittedByUserId,
    ) {}
}
