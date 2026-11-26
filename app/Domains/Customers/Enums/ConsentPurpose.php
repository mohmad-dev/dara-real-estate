<?php

namespace App\Domains\Customers\Enums;

enum ConsentPurpose: string
{
    case ContactRequest = 'contact_request';
    case Marketing = 'marketing';
    case OwnerSubmission = 'owner_submission';

    public function label(): string
    {
        return __('customers.enums.consent_purpose.'.$this->value);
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
