<?php

namespace App\Domains\Customers\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Contacted = 'contacted';
    case ConvertedToViewing = 'converted_to_viewing';
    case Closed = 'closed';

    public function label(): string
    {
        return __('customers.enums.inquiry_status.'.$this->value);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::New => in_array($next, [self::Assigned, self::Contacted, self::ConvertedToViewing, self::Closed], true),
            self::Assigned => in_array($next, [self::Contacted, self::ConvertedToViewing, self::Closed], true),
            self::Contacted => in_array($next, [self::ConvertedToViewing, self::Closed], true),
            self::ConvertedToViewing => $next === self::Closed,
            self::Closed => false,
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
