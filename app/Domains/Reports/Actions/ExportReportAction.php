<?php

namespace App\Domains\Reports\Actions;

use App\Domains\Reports\Data\ExportReportData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Reports\Queries\DemandReportQuery;
use App\Domains\Reports\Queries\FinancialReportQuery;
use App\Domains\Reports\Queries\OperationalReportQuery;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

final class ExportReportAction
{
    public function __construct(
        private readonly OperationalReportQuery $operationalReportQuery,
        private readonly FinancialReportQuery $financialReportQuery,
        private readonly DemandReportQuery $demandReportQuery,
        private readonly AgentPerformanceQuery $agentPerformanceQuery,
    ) {}

    /**
     * @return array{headers: list<string>, rows: list<list<string>>, filename: string}
     *
     * @throws AuthorizationException
     */
    public function execute(ExportReportData $data, User $actor): array
    {
        if (! $actor->can(PermissionName::RecordsExport->value)) {
            throw new AuthorizationException('Exporting reports requires records.export permission.');
        }

        $reason = trim($data->reason);
        if ($reason === '') {
            throw new InvalidArgumentException('An export reason is required.');
        }

        $range = new ReportDateRangeData(from: $data->from, to: $data->to);

        [$headers, $rows] = match ($data->reportType) {
            'operational' => $this->formatOperational($actor, $range),
            'financial' => $this->formatFinancial($actor, $range),
            'demand' => $this->formatDemand($actor, $range),
            'agent_performance' => $this->formatAgentPerformance($actor, $range),
            default => throw new InvalidArgumentException('Unsupported report type.'),
        };

        activity()
            ->causedBy($actor)
            ->event('report_exported')
            ->withProperties([
                'report_type' => $data->reportType,
                'reason' => $reason,
                'row_count' => count($rows),
                'from' => $data->from?->toDateString(),
                'to' => $data->to?->toDateString(),
            ])
            ->log('Report exported');

        return [
            'headers' => $headers,
            'rows' => $rows,
            'filename' => 'report-'.$data->reportType.'-'.now()->format('Y-m-d-His').'.csv',
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function formatOperational(User $actor, ReportDateRangeData $range): array
    {
        $report = $this->operationalReportQuery->execute($actor, $range);

        return [
            [__('reports.csv_headers.metric'), __('reports.csv_headers.value')],
            [
                [__('reports.metrics.total_properties'), (string) $report->totalProperties],
                [__('reports.metrics.available_properties'), (string) $report->availableProperties],
                [__('reports.metrics.reserved_properties'), (string) $report->reservedProperties],
                [__('reports.metrics.pending_verification_properties'), (string) $report->pendingVerificationProperties],
                [__('reports.metrics.verification_due_properties'), (string) $report->verificationDueProperties],
                [__('reports.metrics.published_listings'), (string) $report->publishedListings],
                [__('reports.metrics.pending_owner_requests'), (string) $report->pendingOwnerRequests],
                [__('reports.metrics.open_inquiries'), (string) $report->openInquiries],
                [__('reports.metrics.scheduled_viewings'), (string) $report->scheduledViewings],
                [__('reports.metrics.completed_viewings'), (string) $report->completedViewings],
                [__('reports.metrics.active_reservations'), (string) $report->activeReservations],
                [__('reports.metrics.open_deals'), (string) $report->openDeals],
                [__('reports.metrics.completed_deals'), (string) $report->completedDeals],
                [__('reports.metrics.lost_deals'), (string) $report->lostDeals],
            ],
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function formatFinancial(User $actor, ReportDateRangeData $range): array
    {
        $report = $this->financialReportQuery->execute($actor, $range);

        return [
            [__('reports.csv_headers.metric'), __('reports.csv_headers.value')],
            [
                [__('reports.metrics.total_revenue_inflow'), $report->totalRevenueInflow],
                [__('reports.metrics.collected_revenue'), $report->collectedRevenue],
                [__('reports.metrics.outstanding_receivables'), $report->outstandingReceivables],
                [__('reports.metrics.commission_revenue'), $report->commissionRevenue],
                [__('reports.metrics.agent_commissions_payable'), $report->agentCommissionsPayable],
                [__('reports.metrics.broker_commissions_payable'), $report->brokerCommissionsPayable],
                [__('reports.metrics.marketing_expenses'), $report->marketingExpenses],
                [__('reports.metrics.operating_expenses'), $report->operatingExpenses],
                [__('reports.metrics.total_outflow'), $report->totalOutflow],
                [__('reports.metrics.paid_outflow'), $report->paidOutflow],
                [__('reports.metrics.outstanding_payables'), $report->outstandingPayables],
                [__('reports.metrics.net_profit_accrual'), $report->netProfitAccrual],
                [__('reports.metrics.net_cash_flow'), $report->netCashFlow],
                [__('reports.metrics.completed_deals'), (string) $report->completedDealsCount],
                [__('reports.metrics.completed_deals_volume'), $report->completedDealsVolume],
            ],
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function formatDemand(User $actor, ReportDateRangeData $range): array
    {
        $report = $this->demandReportQuery->execute($actor, $range);
        $rows = [];

        foreach ($report->topLocations as $location) {
            $rows[] = [__('reports.demand.location'), $location['location_name'], (string) $location['demand_count']];
        }

        foreach ($report->topCategories as $category) {
            $rows[] = [__('reports.demand.category'), $category['label'], (string) $category['demand_count']];
        }

        foreach ($report->budgetBrackets as $bracket) {
            $rows[] = [__('reports.demand.bracket'), $bracket['label'], (string) $bracket['customer_count']];
        }

        return [
            [__('reports.csv_headers.dimension'), __('reports.csv_headers.item'), __('reports.csv_headers.count')],
            $rows,
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function formatAgentPerformance(User $actor, ReportDateRangeData $range): array
    {
        $performanceRows = $this->agentPerformanceQuery->execute($actor, $range);
        $rows = [];

        foreach ($performanceRows as $row) {
            $rows[] = [
                $row->agentName,
                (string) $row->assignedCustomers,
                (string) $row->openFollowUps,
                (string) $row->viewingsTotal,
                (string) $row->viewingsCompleted,
                (string) $row->dealsOpen,
                (string) $row->dealsCompleted,
                $row->completedDealsVolume,
                $row->commissionsEarned,
                $row->commissionsPaid,
                $row->commissionsOutstanding,
            ];
        }

        return [
            [
                __('reports.agent_columns.agent'),
                __('reports.agent_columns.assigned_customers'),
                __('reports.agent_columns.open_follow_ups'),
                __('reports.agent_columns.viewings_total'),
                __('reports.agent_columns.viewings_completed'),
                __('reports.agent_columns.deals_open'),
                __('reports.agent_columns.deals_completed'),
                __('reports.agent_columns.completed_deals_volume'),
                __('reports.agent_columns.commissions_earned'),
                __('reports.agent_columns.commissions_paid'),
                __('reports.agent_columns.commissions_outstanding'),
            ],
            $rows,
        ];
    }
}
