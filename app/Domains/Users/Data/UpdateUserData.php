<?php

namespace App\Domains\Users\Data;

use App\Domains\Users\Enums\UserRole;

final readonly class UpdateUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public UserRole $role,
        public ?string $password = null,
        public ?string $phone = null,
    ) {}
}
