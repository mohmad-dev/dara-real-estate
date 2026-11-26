<?php

namespace App\Filament\Widgets;

use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Reports\Queries\FinancialReportQuery;
use App\Domains\Reports\Queries\OperationalReportQuery;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BrokerageOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->can(PermissionName::ReportsViewOperational->value)
            || $user->can(PermissionName::ReportsViewFinancial->value)
            || $user->can(PermissionName::ReportsViewOwn->value);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        if ($user->can(PermissionName::ReportsViewOperational->value)) {
            $report = app(OperationalReportQuery::class)->execute($user);

            return [
                Stat::make(__('reports.metrics.published_listings'), (string) $report->publishedListings)
                    ->color('primary'),
                Stat::make(__('reports.metrics.open_inquiries'), (string) $report->openInquiries)
                    ->color('info'),
                Stat::make(__('reports.metrics.scheduled_viewings'), (string) $report->scheduledViewings)
                    ->color('info'),
                Stat::make(__('reports.metrics.verification_due_properties'), (string) $report->verificationDueProperties)
                    ->color($report->verificationDueProperties > 0 ? 'warning' : 'success'),
                Stat::make(__('reports.metrics.open_deals'), (string) $report->openDeals)
                    ->color('success'),
            ];
        }

        if ($user->can(PermissionName::ReportsViewFinancial->value)) {
            $report = app(FinancialReportQuery::class)->execute($user);

            return [
                Stat::make(
                    __('reports.metrics.total_revenue_inflow'),
                    number_format((float) $report->totalRevenueInflow, 2).' '.__('reports.metrics.egp'),
                )->color('primary'),
                Stat::make(
                    __('reports.metrics.collected_revenue'),
                    number_format((float) $report->collectedRevenue, 2).' '.__('reports.metrics.egp'),
                )->color('success'),
                Stat::make(
                    __('reports.metrics.total_outflow'),
                    number_format((float) $report->totalOutflow, 2).' '.__('reports.metrics.egp'),
                )->color('warning'),
                Stat::make(
                    __('reports.metrics.net_profit_accrual'),
                    number_format((float) $report->netProfitAccrual, 2).' '.__('reports.metrics.egp'),
                )->color(bccomp($report->netProfitAccrual, '0.00', 2) >= 0 ? 'success' : 'danger'),
            ];
        }

        if ($user->can(PermissionName::ReportsViewOwn->value)) {
            $rows = app(AgentPerformanceQuery::class)->execute($user);
            $own = $rows[0] ?? null;
            if ($own === null) {
                return [];
            }

            return [
                Stat::make(__('reports.agent_columns.assigned_customers'), (string) $own->assignedCustomers)
                    ->color('primary'),
                Stat::make(__('reports.agent_columns.open_follow_ups'), (string) $own->openFollowUps)
                    ->color($own->openFollowUps > 0 ? 'warning' : 'success'),
                Stat::make(__('reports.agent_columns.viewings_completed'), (string) $own->viewingsCompleted)
                    ->color('info'),
                Stat::make(__('reports.agent_columns.deals_completed'), (string) $own->dealsCompleted)
                    ->color('success'),
                Stat::make(
                    __('reports.agent_columns.commissions_earned'),
                    number_format((float) $own->commissionsEarned, 2).' '.__('reports.metrics.egp'),
                )->color('success'),
            ];
        }

        return [];
    }
}
