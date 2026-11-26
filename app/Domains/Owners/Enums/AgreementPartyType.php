<?php

namespace App\Domains\Owners\Enums;

enum AgreementPartyType: string
{
    case Owner = 'owner';
    case ExternalBroker = 'external_broker';
    case StaffAgent = 'staff_agent';

    public function label(): string
    {
        return __('owners.enums.agreement_party_type.'.$this->value);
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
