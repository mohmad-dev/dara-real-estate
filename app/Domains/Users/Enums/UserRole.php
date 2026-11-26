<?php

namespace App\Domains\Users\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Finance = 'finance';
    case Agent = 'agent';

    public function label(): string
    {
        return __('users.roles.'.$this->value);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
