<?php

namespace App\Domains\Users\Data;

final readonly class IssueApiTokenData
{
    public function __construct(
        public string $email,
        public string $password,
        public string $deviceName,
    ) {}
}
