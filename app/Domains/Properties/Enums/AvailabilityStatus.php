<?php

namespace App\Domains\Properties\Enums;

enum AvailabilityStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case PendingVerification = 'pending_verification';
    case Sold = 'sold';
    case Rented = 'rented';

    public function label(): string
    {
        return __('properties.enums.availability_status.'.$this->value);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Available => in_array($next, [self::Available, self::Reserved, self::Sold, self::Rented, self::PendingVerification], true),
            self::Reserved => in_array($next, [self::PendingVerification, self::Sold, self::Rented], true),
            self::PendingVerification => in_array($next, [self::Available, self::Sold, self::Rented], true),
            self::Rented => in_array($next, [self::Rented, self::Available, self::PendingVerification, self::Sold], true),
            self::Sold => false,
        };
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
