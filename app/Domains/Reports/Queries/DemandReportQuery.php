<?php

namespace App\Domains\Reports\Queries;

use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Models\Location;
use App\Domains\Reports\Data\DemandReportData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final class DemandReportQuery
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, ?ReportDateRangeData $range = null): DemandReportData
    {
        if (! $actor->can(PermissionName::ReportsViewOperational->value)) {
            throw new AuthorizationException('Demand reports require reports.view_operational permission.');
        }

        $range ??= new ReportDateRangeData;

        $customersQuery = Customer::query();
        $range->applyToQuery($customersQuery);
        $customers = $customersQuery->get(['preferred_location_ids', 'desired_categories', 'budget_min', 'budget_max']);

        $inquiriesQuery = Inquiry::query()->with('property:id,location_id,category');
        $range->applyToQuery($inquiriesQuery);
        $inquiries = $inquiriesQuery->get(['id', 'property_id']);

        /** @var array<int, int> $locationCounts */
        $locationCounts = [];
        /** @var array<string, int> $categoryCounts */
        $categoryCounts = [];

        $brackets = [
            'under_1m' => 0,
            'between_1m_2_5m' => 0,
            'between_2_5m_5m' => 0,
            'over_5m' => 0,
            'unspecified' => 0,
        ];

        foreach ($customers as $customer) {
            foreach ($customer->preferred_location_ids ?? [] as $locationId) {
                $id = (int) $locationId;
                if ($id > 0) {
                    $locationCounts[$id] = ($locationCounts[$id] ?? 0) + 1;
                }
            }

            foreach ($customer->desired_categories ?? [] as $category) {
                $cat = (string) $category;
                if ($cat !== '') {
                    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
                }
            }

            $budget = $customer->budget_max ?? $customer->budget_min;
            if ($budget === null || ! is_numeric((string) $budget)) {
                $brackets['unspecified']++;
            } else {
                /** @var numeric-string $amount */
                $amount = (string) $budget;
                if (bccomp($amount, '1000000.00', 2) < 0) {
                    $brackets['under_1m']++;
                } elseif (bccomp($amount, '2500000.00', 2) <= 0) {
                    $brackets['between_1m_2_5m']++;
                } elseif (bccomp($amount, '5000000.00', 2) <= 0) {
                    $brackets['between_2_5m_5m']++;
                } else {
                    $brackets['over_5m']++;
                }
            }
        }

        foreach ($inquiries as $inquiry) {
            if ($inquiry->property !== null) {
                $locId = (int) $inquiry->property->location_id;
                if ($locId > 0) {
                    $locationCounts[$locId] = ($locationCounts[$locId] ?? 0) + 1;
                }

                $cat = $inquiry->property->category->value;
                $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
            }
        }

        arsort($locationCounts);
        $topLocationIds = array_slice(array_keys($locationCounts), 0, 10);
        /** @var array<int, string> $locationNames */
        $locationNames = $topLocationIds === []
            ? []
            : Location::query()->whereIn('id', $topLocationIds)->pluck('name_ar', 'id')->all();

        $topLocations = [];
        foreach ($topLocationIds as $locId) {
            $topLocations[] = [
                'location_id' => $locId,
                'location_name' => $locationNames[$locId] ?? "#{$locId}",
                'demand_count' => $locationCounts[$locId],
            ];
        }

        arsort($categoryCounts);
        $topCategories = [];
        foreach ($categoryCounts as $cat => $count) {
            $topCategories[] = [
                'category' => $cat,
                'label' => PropertyCategory::tryFrom($cat)?->label() ?? $cat,
                'demand_count' => $count,
            ];
        }

        $budgetBrackets = [];
        foreach ($brackets as $key => $count) {
            $budgetBrackets[] = [
                'bracket_key' => $key,
                'label' => __('reports.demand.brackets.'.$key),
                'customer_count' => $count,
            ];
        }

        return new DemandReportData(
            topLocations: $topLocations,
            topCategories: $topCategories,
            budgetBrackets: $budgetBrackets,
            totalCustomersAnalyzed: $customers->count(),
            totalInquiriesAnalyzed: $inquiries->count(),
        );
    }
}
