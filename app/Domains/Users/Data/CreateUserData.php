<?php

namespace App\Domains\Users\Data;

use App\Domains\Users\Enums\UserRole;

final readonly class CreateUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public UserRole $role,
        public ?string $phone = null,
    ) {}
}
