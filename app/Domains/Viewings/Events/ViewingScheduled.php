<?php

namespace App\Domains\Viewings\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ViewingScheduled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $viewingId,
        public readonly int $propertyId,
        public readonly int $customerId,
        public readonly int $agentId,
        public readonly string $scheduledAt,
    ) {}
}
