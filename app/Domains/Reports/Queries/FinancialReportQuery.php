<?php

namespace App\Domains\Reports\Queries;

use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Reports\Data\FinancialReportData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final class FinancialReportQuery
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, ?ReportDateRangeData $range = null): FinancialReportData
    {
        if (! $actor->can(PermissionName::ReportsViewFinancial->value)) {
            throw new AuthorizationException('Financial reports require reports.view_financial permission.');
        }

        $range ??= new ReportDateRangeData;

        $ledgerQuery = LedgerEntry::query()
            ->where('status', '!=', LedgerEntryStatus::Void->value);
        $range->applyToQuery($ledgerQuery);

        $entries = $ledgerQuery->get([
            'entry_type',
            'direction',
            'total_amount',
            'paid_amount',
            'outstanding_amount',
        ]);

        $totalRevenueInflow = '0.00';
        $collectedRevenue = '0.00';
        $outstandingReceivables = '0.00';
        $commissionRevenue = '0.00';
        $agentCommissionsPayable = '0.00';
        $brokerCommissionsPayable = '0.00';
        $marketingExpenses = '0.00';
        $operatingExpenses = '0.00';
        $totalOutflow = '0.00';
        $paidOutflow = '0.00';
        $outstandingPayables = '0.00';

        foreach ($entries as $entry) {
            /** @var numeric-string $total */
            $total = (string) $entry->total_amount;
            /** @var numeric-string $paid */
            $paid = (string) $entry->paid_amount;
            /** @var numeric-string $outstanding */
            $outstanding = (string) $entry->outstanding_amount;

            if ($entry->direction === LedgerDirection::Inflow) {
                $totalRevenueInflow = bcadd($totalRevenueInflow, $total, 2);
                $collectedRevenue = bcadd($collectedRevenue, $paid, 2);
                $outstandingReceivables = bcadd($outstandingReceivables, $outstanding, 2);
            } else {
                $totalOutflow = bcadd($totalOutflow, $total, 2);
                $paidOutflow = bcadd($paidOutflow, $paid, 2);
                $outstandingPayables = bcadd($outstandingPayables, $outstanding, 2);
            }

            match ($entry->entry_type) {
                LedgerEntryType::CommissionReceivable => $commissionRevenue = bcadd($commissionRevenue, $total, 2),
                LedgerEntryType::AgentCommissionPayable => $agentCommissionsPayable = bcadd($agentCommissionsPayable, $total, 2),
                LedgerEntryType::BrokerCommissionPayable => $brokerCommissionsPayable = bcadd($brokerCommissionsPayable, $total, 2),
                LedgerEntryType::MarketingExpense => $marketingExpenses = bcadd($marketingExpenses, $total, 2),
                LedgerEntryType::OperatingExpense => $operatingExpenses = bcadd($operatingExpenses, $total, 2),
                default => null,
            };
        }

        $dealsQuery = Deal::query()
            ->where('pipeline_status', DealStatus::Completed->value);
        $range->applyToQuery($dealsQuery, 'completed_at');

        $completedDeals = $dealsQuery->get(['agreed_price']);
        $completedDealsCount = $completedDeals->count();
        $completedDealsVolume = '0.00';

        foreach ($completedDeals as $deal) {
            if ($deal->agreed_price !== null) {
                /** @var numeric-string $price */
                $price = (string) $deal->agreed_price;
                $completedDealsVolume = bcadd($completedDealsVolume, $price, 2);
            }
        }

        return new FinancialReportData(
            totalRevenueInflow: $totalRevenueInflow,
            collectedRevenue: $collectedRevenue,
            outstandingReceivables: $outstandingReceivables,
            commissionRevenue: $commissionRevenue,
            agentCommissionsPayable: $agentCommissionsPayable,
            brokerCommissionsPayable: $brokerCommissionsPayable,
            marketingExpenses: $marketingExpenses,
            operatingExpenses: $operatingExpenses,
            totalOutflow: $totalOutflow,
            paidOutflow: $paidOutflow,
            outstandingPayables: $outstandingPayables,
            netProfitAccrual: bcsub($totalRevenueInflow, $totalOutflow, 2),
            netCashFlow: bcsub($collectedRevenue, $paidOutflow, 2),
            completedDealsCount: $completedDealsCount,
            completedDealsVolume: $completedDealsVolume,
        );
    }
}
