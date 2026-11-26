<?php

namespace App\Domains\Finance\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case InstaPay = 'instapay';
    case VodafoneCash = 'vodafone_cash';
    case Cheque = 'cheque';

    public function label(): string
    {
        return __('finance.enums.payment_method.'.$this->value);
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
