<?php

namespace App\Domains\Properties\Enums;

enum PropertySourceType: string
{
    case DirectOwner = 'direct_owner';
    case StaffAgent = 'staff_agent';
    case ExternalBroker = 'external_broker';
    case Developer = 'developer';

    public function label(): string
    {
        return __('properties.enums.source_type.'.$this->value);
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
