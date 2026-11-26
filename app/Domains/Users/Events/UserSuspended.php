<?php

namespace App\Domains\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserSuspended
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public int $suspendedByUserId,
        public string $reason,
    ) {}
}
