<?php

namespace App\Domains\Customers\Enums;

enum InquiryType: string
{
    case ViewingRequest = 'viewing_request';
    case CallbackRequest = 'callback_request';
    case General = 'general';

    public function label(): string
    {
        return __('customers.enums.inquiry_type.'.$this->value);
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
