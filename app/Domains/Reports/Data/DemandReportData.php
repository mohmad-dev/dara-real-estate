<?php

namespace App\Domains\Reports\Data;

final readonly class DemandReportData
{
    /**
     * @param  list<array{location_id: int, location_name: string, demand_count: int}>  $topLocations
     * @param  list<array{category: string, label: string, demand_count: int}>  $topCategories
     * @param  list<array{bracket_key: string, label: string, customer_count: int}>  $budgetBrackets
     */
    public function __construct(
        public array $topLocations,
        public array $topCategories,
        public array $budgetBrackets,
        public int $totalCustomersAnalyzed,
        public int $totalInquiriesAnalyzed,
    ) {}
}
