<?php

namespace App\Domains\Customers\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InquiryAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $inquiryId,
        public readonly int $assignedAgentId,
        public readonly int $assignedByUserId,
    ) {}
}
