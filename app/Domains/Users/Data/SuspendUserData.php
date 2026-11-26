<?php

namespace App\Domains\Users\Data;

final readonly class SuspendUserData
{
    public function __construct(
        public string $reason,
    ) {}
}
