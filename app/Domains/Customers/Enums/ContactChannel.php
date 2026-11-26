<?php

namespace App\Domains\Customers\Enums;

enum ContactChannel: string
{
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return __('customers.enums.contact_channel.'.$this->value);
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
