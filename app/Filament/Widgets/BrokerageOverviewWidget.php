<?php

namespace App\Filament\Widgets;

use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Reports\Queries\FinancialReportQuery;
use App\Domains\Reports\Queries\OperationalReportQuery;
use App\Domains\Users\Enums\PermissionName;
use App\Filament\Resources\Customers\InquiryResource;
use App\Filament\Resources\Deals\DealResource;
use App\Filament\Resources\Finance\LedgerEntryResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Viewings\ViewingResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class BrokerageOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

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
            $metrics = app()->runningUnitTests()
                ? (static function () use ($user): array {
                    $r = app(OperationalReportQuery::class)->execute($user);

                    return [
                        'publishedListings' => $r->publishedListings,
                        'openInquiries' => $r->openInquiries,
                        'scheduledViewings' => $r->scheduledViewings,
                        'verificationDueProperties' => $r->verificationDueProperties,
                        'openDeals' => $r->openDeals,
                    ];
                })()
                : Cache::remember(
                    'filament:overview:operational:v2:'.$user->getKey(),
                    60,
                    static function () use ($user): array {
                        $r = app(OperationalReportQuery::class)->execute($user);

                        return [
                            'publishedListings' => $r->publishedListings,
                            'openInquiries' => $r->openInquiries,
                            'scheduledViewings' => $r->scheduledViewings,
                            'verificationDueProperties' => $r->verificationDueProperties,
                            'openDeals' => $r->openDeals,
                        ];
                    },
                );

            return [
                Stat::make(__('reports.metrics.published_listings'), (string) $metrics['publishedListings'])
                    ->icon(Heroicon::OutlinedHomeModern)
                    ->url(PropertyResource::getUrl('index'))
                    ->color('primary'),
                Stat::make(__('reports.metrics.open_inquiries'), (string) $metrics['openInquiries'])
                    ->icon(Heroicon::OutlinedInbox)
                    ->url(InquiryResource::getUrl('index'))
                    ->color('info'),
                Stat::make(__('reports.metrics.scheduled_viewings'), (string) $metrics['scheduledViewings'])
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->url(ViewingResource::getUrl('index'))
                    ->color('info'),
                Stat::make(__('reports.metrics.verification_due_properties'), (string) $metrics['verificationDueProperties'])
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->url(PropertyResource::getUrl('index'))
                    ->color($metrics['verificationDueProperties'] > 0 ? 'warning' : 'success'),
                Stat::make(__('reports.metrics.open_deals'), (string) $metrics['openDeals'])
                    ->icon(Heroicon::OutlinedBriefcase)
                    ->url(DealResource::getUrl('index'))
                    ->color('success'),
            ];
        }

        if ($user->can(PermissionName::ReportsViewFinancial->value)) {
            $metrics = app()->runningUnitTests()
                ? (static function () use ($user): array {
                    $r = app(FinancialReportQuery::class)->execute($user);

                    return [
                        'totalRevenueInflow' => $r->totalRevenueInflow,
                        'collectedRevenue' => $r->collectedRevenue,
                        'totalOutflow' => $r->totalOutflow,
                        'netProfitAccrual' => $r->netProfitAccrual,
                    ];
                })()
                : Cache::remember(
                    'filament:overview:financial:v2:'.$user->getKey(),
                    60,
                    static function () use ($user): array {
                        $r = app(FinancialReportQuery::class)->execute($user);

                        return [
                            'totalRevenueInflow' => $r->totalRevenueInflow,
                            'collectedRevenue' => $r->collectedRevenue,
                            'totalOutflow' => $r->totalOutflow,
                            'netProfitAccrual' => $r->netProfitAccrual,
                        ];
                    },
                );

            return [
                Stat::make(
                    __('reports.metrics.total_revenue_inflow'),
                    number_format((float) $metrics['totalRevenueInflow'], 2).' '.__('reports.metrics.egp'),
                )->icon(Heroicon::OutlinedBanknotes)->url(LedgerEntryResource::getUrl('index'))->color('primary'),
                Stat::make(
                    __('reports.metrics.collected_revenue'),
                    number_format((float) $metrics['collectedRevenue'], 2).' '.__('reports.metrics.egp'),
                )->icon(Heroicon::OutlinedCheckCircle)->url(LedgerEntryResource::getUrl('index'))->color('success'),
                Stat::make(
                    __('reports.metrics.total_outflow'),
                    number_format((float) $metrics['totalOutflow'], 2).' '.__('reports.metrics.egp'),
                )->icon(Heroicon::OutlinedArrowTrendingDown)->url(LedgerEntryResource::getUrl('index'))->color('warning'),
                Stat::make(
                    __('reports.metrics.net_profit_accrual'),
                    number_format((float) $metrics['netProfitAccrual'], 2).' '.__('reports.metrics.egp'),
                )->icon(Heroicon::OutlinedScale)->url(LedgerEntryResource::getUrl('index'))->color(bccomp((string) $metrics['netProfitAccrual'], '0.00', 2) >= 0 ? 'success' : 'danger'),
            ];
        }

        if ($user->can(PermissionName::ReportsViewOwn->value)) {
            $own = app()->runningUnitTests()
                ? (static function () use ($user): ?array {
                    $r = app(AgentPerformanceQuery::class)->execute($user)[0] ?? null;

                    return $r === null ? null : [
                        'assignedCustomers' => $r->assignedCustomers,
                        'openFollowUps' => $r->openFollowUps,
                        'viewingsCompleted' => $r->viewingsCompleted,
                        'dealsCompleted' => $r->dealsCompleted,
                        'commissionsEarned' => $r->commissionsEarned,
                    ];
                })()
                : Cache::remember(
                    'filament:overview:agent:v2:'.$user->getKey(),
                    60,
                    static function () use ($user): ?array {
                        $r = app(AgentPerformanceQuery::class)->execute($user)[0] ?? null;

                        return $r === null ? null : [
                            'assignedCustomers' => $r->assignedCustomers,
                            'openFollowUps' => $r->openFollowUps,
                            'viewingsCompleted' => $r->viewingsCompleted,
                            'dealsCompleted' => $r->dealsCompleted,
                            'commissionsEarned' => $r->commissionsEarned,
                        ];
                    },
                );
            if ($own === null) {
                return [];
            }

            return [
                Stat::make(__('reports.agent_columns.assigned_customers'), (string) $own['assignedCustomers'])
                    ->icon(Heroicon::OutlinedUsers)
                    ->color('primary'),
                Stat::make(__('reports.agent_columns.open_follow_ups'), (string) $own['openFollowUps'])
                    ->icon(Heroicon::OutlinedClock)
                    ->color($own['openFollowUps'] > 0 ? 'warning' : 'success'),
                Stat::make(__('reports.agent_columns.viewings_completed'), (string) $own['viewingsCompleted'])
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('info'),
                Stat::make(__('reports.agent_columns.deals_completed'), (string) $own['dealsCompleted'])
                    ->icon(Heroicon::OutlinedBriefcase)
                    ->color('success'),
                Stat::make(
                    __('reports.agent_columns.commissions_earned'),
                    number_format((float) $own['commissionsEarned'], 2).' '.__('reports.metrics.egp'),
                )->icon(Heroicon::OutlinedCurrencyDollar)->color('success'),
            ];
        }

        return [];
    }
}
