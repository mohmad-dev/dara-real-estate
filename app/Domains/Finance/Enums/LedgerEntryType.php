<?php

namespace App\Domains\Finance\Enums;

enum LedgerEntryType: string
{
    case CommissionReceivable = 'commission_receivable';
    case AgentCommissionPayable = 'agent_commission_payable';
    case BrokerCommissionPayable = 'broker_commission_payable';
    case PromotionFee = 'promotion_fee';
    case PhotographyFee = 'photography_fee';
    case MarketingExpense = 'marketing_expense';
    case OperatingExpense = 'operating_expense';

    public function label(): string
    {
        return __('finance.enums.entry_type.'.$this->value);
    }

    public function defaultDirection(): LedgerDirection
    {
        return match ($this) {
            self::CommissionReceivable, self::PromotionFee, self::PhotographyFee => LedgerDirection::Inflow,
            self::AgentCommissionPayable, self::BrokerCommissionPayable, self::MarketingExpense, self::OperatingExpense => LedgerDirection::Outflow,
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
