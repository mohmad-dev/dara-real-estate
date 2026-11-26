<?php

namespace App\Domains\Users\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return __('users.statuses.'.$this->value);
    }
}
