<?php

namespace App\Domains\Viewings\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ViewingCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $viewingId,
        public readonly string $status,
    ) {}
}
