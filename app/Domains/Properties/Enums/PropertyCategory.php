<?php

namespace App\Domains\Properties\Enums;

enum PropertyCategory: string
{
    case Apartment = 'apartment';
    case Villa = 'villa';
    case House = 'house';
    case Land = 'land';
    case Shop = 'shop';
    case Office = 'office';
    case CommercialUnit = 'commercial_unit';

    public function label(): string
    {
        return __('properties.enums.category.'.$this->value);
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
