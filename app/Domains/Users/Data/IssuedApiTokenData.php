<?php

namespace App\Domains\Users\Data;

use App\Models\User;

final readonly class IssuedApiTokenData
{
    public function __construct(
        public string $token,
        public User $user,
    ) {}
}
