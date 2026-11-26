<?php

namespace App\Domains\Owners\Enums;

enum CommissionCalculationType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case RentMonths = 'rent_months';

    public function label(): string
    {
        return __('owners.enums.commission_calculation_type.'.$this->value);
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
