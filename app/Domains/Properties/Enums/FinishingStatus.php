<?php

namespace App\Domains\Properties\Enums;

enum FinishingStatus: string
{
    case CoreShell = 'core_shell';
    case SemiFinished = 'semi_finished';
    case Finished = 'finished';
    case SuperLux = 'super_lux';
    case Furnished = 'furnished';

    public function label(): string
    {
        return __('properties.enums.finishing_status.'.$this->value);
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
