<?php

namespace App\Domains\Finance\Enums;

enum LedgerPartyType: string
{
    case Customer = 'customer';
    case Owner = 'owner';
    case User = 'user';
    case ExternalBroker = 'external_broker';
    case Vendor = 'vendor';

    public function label(): string
    {
        return __('finance.enums.party_type.'.$this->value);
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
