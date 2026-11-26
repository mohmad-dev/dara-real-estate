<?php

namespace App\Domains\Reports\Data;

final readonly class FinancialReportData
{
    public function __construct(
        public string $totalRevenueInflow,
        public string $collectedRevenue,
        public string $outstandingReceivables,
        public string $commissionRevenue,
        public string $agentCommissionsPayable,
        public string $brokerCommissionsPayable,
        public string $marketingExpenses,
        public string $operatingExpenses,
        public string $totalOutflow,
        public string $paidOutflow,
        public string $outstandingPayables,
        public string $netProfitAccrual,
        public string $netCashFlow,
        public int $completedDealsCount,
        public string $completedDealsVolume,
    ) {}
}
