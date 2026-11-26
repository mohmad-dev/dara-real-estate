<?php

namespace App\Domains\Reports\Queries;

use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Reports\Data\AgentPerformanceRowData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Reports\Models\AgentTarget;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AgentPerformanceQuery
{
    /**
     * @return list<AgentPerformanceRowData>
     *
     * @throws AuthorizationException
     */
    public function execute(User $actor, ?ReportDateRangeData $range = null, ?int $filterAgentId = null): array
    {
        $canViewAll = $actor->can(PermissionName::ReportsViewOperational->value)
            || $actor->can(PermissionName::ReportsViewFinancial->value);

        if (! $canViewAll) {
            if (! $actor->can(PermissionName::ReportsViewOwn->value)) {
                throw new AuthorizationException('Agent performance reports require reports.view_own or managerial report permissions.');
            }

            if ($filterAgentId !== null && $filterAgentId !== (int) $actor->getKey()) {
                throw new AuthorizationException('Agents may only view their own performance report.');
            }

            /** @var Collection<int, User> $agents */
            $agents = collect([$actor]);
        } else {
            if ($filterAgentId !== null) {
                $agents = User::query()->whereKey($filterAgentId)->get();
            } else {
                $referencedIds = array_values(array_unique(array_merge(
                    Deal::query()->pluck('assigned_agent_id')->filter()->all(),
                    Viewing::query()->pluck('agent_id')->filter()->all(),
                    Customer::query()->pluck('assigned_agent_id')->filter()->all(),
                )));

                $agents = User::query()
                    ->where('status', UserStatus::Active->value)
                    ->where(static function (Builder $query) use ($referencedIds): void {
                        $query->role(UserRole::Agent->value);
                        if ($referencedIds !== []) {
                            $query->orWhereIn('id', $referencedIds);
                        }
                    })
                    ->orderBy('name')
                    ->get();
            }
        }

        $range ??= new ReportDateRangeData;
        $rows = [];

        foreach ($agents as $agent) {
            $agentId = (int) $agent->getKey();

            $customersQuery = Customer::query()->where('assigned_agent_id', $agentId);
            $range->applyToQuery($customersQuery);
            $assignedCustomers = $customersQuery->count();

            $openFollowUps = CustomerInteraction::query()
                ->openFollowUps()
                ->where(static function (Builder $query) use ($agentId): void {
                    $query->where('user_id', $agentId)
                        ->orWhereHas('customer', static fn (Builder $customerQuery) => $customerQuery->where('assigned_agent_id', $agentId));
                })
                ->count();

            $viewingsQuery = Viewing::query()->where('agent_id', $agentId);
            $range->applyToQuery($viewingsQuery, 'scheduled_at');
            $viewingsTotal = (clone $viewingsQuery)->count();
            $viewingsCompleted = (clone $viewingsQuery)->where('status', ViewingStatus::Completed->value)->count();

            $openDealsQuery = Deal::query()
                ->where('assigned_agent_id', $agentId)
                ->whereIn('pipeline_status', [
                    DealStatus::New->value,
                    DealStatus::Negotiating->value,
                    DealStatus::Agreed->value,
                ]);
            $range->applyToQuery($openDealsQuery);
            $dealsOpen = $openDealsQuery->count();

            $completedDealsQuery = Deal::query()
                ->where('assigned_agent_id', $agentId)
                ->where('pipeline_status', DealStatus::Completed->value);
            $range->applyToQuery($completedDealsQuery, 'completed_at');
            $completedDeals = $completedDealsQuery->get(['agreed_price']);
            $dealsCompleted = $completedDeals->count();
            $completedDealsVolume = '0.00';

            foreach ($completedDeals as $deal) {
                if ($deal->agreed_price !== null) {
                    /** @var numeric-string $price */
                    $price = (string) $deal->agreed_price;
                    $completedDealsVolume = bcadd($completedDealsVolume, $price, 2);
                }
            }

            $commissionsQuery = LedgerEntry::query()
                ->where('status', '!=', LedgerEntryStatus::Void->value)
                ->where('entry_type', LedgerEntryType::AgentCommissionPayable->value)
                ->where('party_type', LedgerPartyType::User->value)
                ->where('party_id', $agentId);
            $range->applyToQuery($commissionsQuery);

            $commissionEntries = $commissionsQuery->get(['total_amount', 'paid_amount', 'outstanding_amount']);
            $commissionsEarned = '0.00';
            $commissionsPaid = '0.00';
            $commissionsOutstanding = '0.00';

            foreach ($commissionEntries as $entry) {
                /** @var numeric-string $total */
                $total = (string) $entry->total_amount;
                /** @var numeric-string $paid */
                $paid = (string) $entry->paid_amount;
                /** @var numeric-string $outstanding */
                $outstanding = (string) $entry->outstanding_amount;

                $commissionsEarned = bcadd($commissionsEarned, $total, 2);
                $commissionsPaid = bcadd($commissionsPaid, $paid, 2);
                $commissionsOutstanding = bcadd($commissionsOutstanding, $outstanding, 2);
            }

            $targetsQuery = AgentTarget::query()->where('user_id', $agentId);
            if ($range->from === null && $range->to === null) {
                $targetsQuery->where('period_month', now()->startOfMonth()->toDateString());
            } else {
                if ($range->from !== null) {
                    $targetsQuery->where('period_month', '>=', $range->from->copy()->startOfMonth()->toDateString());
                }
                if ($range->to !== null) {
                    $targetsQuery->where('period_month', '<=', $range->to->copy()->startOfMonth()->toDateString());
                }
            }

            $agentTargets = $targetsQuery->get(['target_viewings', 'target_deals', 'target_sales_volume']);
            $targetViewings = (int) $agentTargets->sum('target_viewings');
            $targetDeals = (int) $agentTargets->sum('target_deals');
            $targetSalesVolume = '0.00';

            foreach ($agentTargets as $targetRow) {
                /** @var numeric-string $rowVolume */
                $rowVolume = (string) $targetRow->target_sales_volume;
                $targetSalesVolume = bcadd($targetSalesVolume, $rowVolume, 2);
            }

            $dealsAchievementPercent = $targetDeals > 0
                ? bcdiv(bcmul((string) $dealsCompleted, '100', 2), (string) $targetDeals, 1)
                : null;

            $volumeAchievementPercent = bccomp($targetSalesVolume, '0.00', 2) > 0
                ? bcdiv(bcmul($completedDealsVolume, '100', 2), $targetSalesVolume, 1)
                : null;

            $rows[] = new AgentPerformanceRowData(
                agentId: $agentId,
                agentName: $agent->name,
                assignedCustomers: $assignedCustomers,
                openFollowUps: $openFollowUps,
                viewingsTotal: $viewingsTotal,
                viewingsCompleted: $viewingsCompleted,
                dealsOpen: $dealsOpen,
                dealsCompleted: $dealsCompleted,
                completedDealsVolume: $completedDealsVolume,
                commissionsEarned: $commissionsEarned,
                commissionsPaid: $commissionsPaid,
                commissionsOutstanding: $commissionsOutstanding,
                targetViewings: $targetViewings,
                targetDeals: $targetDeals,
                targetSalesVolume: $targetSalesVolume,
                dealsAchievementPercent: $dealsAchievementPercent,
                volumeAchievementPercent: $volumeAchievementPercent,
            );
        }

        return $rows;
    }
}
