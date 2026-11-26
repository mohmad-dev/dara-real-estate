<?php

namespace App\Domains\Viewings\Data;

use App\Domains\Viewings\Enums\ViewingStatus;

final readonly class UpdateViewingStatusData
{
    public function __construct(
        public ViewingStatus $status,
        public ?string $customerFeedback = null,
        public ?string $agentNotes = null,
    ) {}
}
