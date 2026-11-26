<?php

namespace App\Domains\Properties\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';
    case Closed = 'closed';
    case Archived = 'archived';
    case Removed = 'removed';

    public function label(): string
    {
        return __('properties.enums.publication_status.'.$this->value);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => in_array($next, [self::Published, self::Hidden, self::Archived, self::Removed], true),
            self::Published => in_array($next, [self::Hidden, self::Closed, self::Archived, self::Removed], true),
            self::Hidden => in_array($next, [self::Published, self::Closed, self::Archived, self::Removed], true),
            self::Closed => $next === self::Archived,
            self::Archived, self::Removed => false,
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
