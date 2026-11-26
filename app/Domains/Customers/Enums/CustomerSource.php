<?php

namespace App\Domains\Customers\Enums;

enum CustomerSource: string
{
    case WebsiteViewing = 'website_viewing';
    case WebsiteCallback = 'website_callback';
    case WhatsApp = 'whatsapp';
    case Referral = 'referral';
    case WalkIn = 'walk_in';

    public function label(): string
    {
        return __('customers.enums.customer_source.'.$this->value);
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
