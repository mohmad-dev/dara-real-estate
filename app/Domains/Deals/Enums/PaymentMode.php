<?php

namespace App\Domains\Deals\Enums;

enum PaymentMode: string
{
    case Cash = 'cash';
    case Installment = 'installment';
    case Rent = 'rent';

    public function label(): string
    {
        return __('deals.enums.payment_mode.'.$this->value);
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
