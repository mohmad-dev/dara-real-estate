<?php

namespace App\Domains\Customers\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class FollowUpScheduled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $interactionId,
        public readonly int $customerId,
        public readonly int $userId,
        public readonly string $nextFollowUpAt,
    ) {}
}
