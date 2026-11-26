<?php

namespace App\Domains\Customers\Data;

use App\Domains\Customers\Enums\InquiryStatus;

final readonly class UpdateInquiryStatusData
{
    public function __construct(
        public InquiryStatus $status,
        public ?int $assignedAgentId = null,
        public ?string $closedReason = null,
    ) {}
}
