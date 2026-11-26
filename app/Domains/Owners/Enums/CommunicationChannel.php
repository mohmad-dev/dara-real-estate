<?php

namespace App\Domains\Owners\Enums;

enum CommunicationChannel: string
{
    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Meeting = 'meeting';
    case Email = 'email';

    public function label(): string
    {
        return __('owners.enums.communication_channel.'.$this->value);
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
