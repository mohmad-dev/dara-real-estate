<?php

namespace App\Domains\Customers\Enums;

enum CustomerStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return __('customers.enums.customer_status.'.$this->value);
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
