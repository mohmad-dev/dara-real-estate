<?php

namespace App\Domains\Properties\Enums;

enum OfferType: string
{
    case Sale = 'sale';
    case Rent = 'rent';

    public function label(): string
    {
        return __('properties.enums.offer_type.'.$this->value);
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
