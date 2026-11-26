<?php

namespace App\Domains\Deals\Enums;

enum DealStatus: string
{
    case New = 'new';
    case Negotiating = 'negotiating';
    case Agreed = 'agreed';
    case Completed = 'completed';
    case Lost = 'lost';

    public function label(): string
    {
        return __('deals.enums.deal_status.'.$this->value);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::New => in_array($next, [self::Negotiating, self::Lost], true),
            self::Negotiating => in_array($next, [self::Agreed, self::Lost], true),
            self::Agreed => in_array($next, [self::Completed, self::Lost], true),
            self::Completed, self::Lost => false,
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
