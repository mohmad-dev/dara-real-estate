<?php

namespace App\Domains\Properties\Enums;

enum VerificationMethod: string
{
    case OwnerCall = 'owner_call';
    case Whatsapp = 'whatsapp';
    case SiteVisit = 'site_visit';
    case DocumentCheck = 'document_check';

    public function label(): string
    {
        return __('properties.enums.verification_method.'.$this->value);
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
