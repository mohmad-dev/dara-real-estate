<?php

namespace App\Domains\Owners\Data;

use App\Domains\Owners\Enums\CommunicationChannel;
use Carbon\CarbonInterface;

final readonly class LogOwnerCommunicationData
{
    public function __construct(
        public int $ownerId,
        public CommunicationChannel $channel,
        public string $summary,
        public ?int $propertyId = null,
        public ?CarbonInterface $communicatedAt = null,
    ) {}
}
