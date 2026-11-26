<?php

namespace App\Domains\Owners\Enums;

enum AgreementOfferType: string
{
    case Sale = 'sale';
    case Rent = 'rent';
    case All = 'all';

    public function label(): string
    {
        return __('owners.enums.agreement_offer_type.'.$this->value);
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
