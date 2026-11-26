<?php

namespace App\Domains\Owners\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class OwnerRequestReviewed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $ownerRequestId,
        public readonly string $trackingCode,
        public readonly string $status,
        public readonly int $reviewedByUserId,
    ) {}
}
