<?php

namespace App\Domains\Customers\Enums;

enum InteractionChannel: string
{
    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Viewing = 'viewing';
    case Meeting = 'meeting';

    public function label(): string
    {
        return __('customers.enums.interaction_channel.'.$this->value);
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
