<?php

namespace App\Domains\Viewings\Enums;

enum ViewingStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return __('viewings.enums.viewing_status.'.$this->value);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Scheduled => in_array($next, [self::Confirmed, self::Cancelled, self::NoShow], true),
            self::Confirmed => in_array($next, [self::Completed, self::Cancelled, self::NoShow], true),
            self::Completed, self::Cancelled, self::NoShow => false,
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
