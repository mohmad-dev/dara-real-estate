<?php

namespace App\Domains\Viewings\Data;

use Carbon\CarbonInterface;

final readonly class RescheduleViewingData
{
    public function __construct(
        public CarbonInterface $newScheduledAt,
        public ?string $agentNotes = null,
    ) {}
}
