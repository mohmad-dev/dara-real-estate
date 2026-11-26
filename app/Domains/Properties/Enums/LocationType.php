<?php

namespace App\Domains\Properties\Enums;

enum LocationType: string
{
    case Governorate = 'governorate';
    case City = 'city';
    case District = 'district';
    case Zone = 'zone';

    public function label(): string
    {
        return __('properties.enums.location_type.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
