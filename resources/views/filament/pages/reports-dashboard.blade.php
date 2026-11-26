<x-filament-panels::page>
    @php
        $operational = $this->getOperationalReport();
        $financial = $this->getFinancialReport();
        $demand = $this->getDemandReport();
        $agentRows = $this->getAgentPerformanceRows();
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="fromDate" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        {{ __('reports.filters.from_date') }}
                    </label>
                    <input
                        id="fromDate"
                        type="date"
                        wire:model.live="fromDate"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                <div>
                    <label for="toDate" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        {{ __('reports.filters.to_date') }}
                    </label>
                    <input
                        id="toDate"
                        type="date"
                        wire:model.live="toDate"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                <button
                    type="button"
                    wire:click="resetFilters"
                    class="rounded-lg border border-gray-300 bg-gray-50 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    {{ __('reports.filters.reset') }}
                </button>
            </div>
        </div>

        @if ($operational !== null)
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    {{ __('reports.sections.operational') }}
                </h2>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ([
                        ['label' => __('reports.metrics.total_properties'), 'value' => $operational->totalProperties],
                        ['label' => __('reports.metrics.available_properties'), 'value' => $operational->availableProperties],
                        ['label' => __('reports.metrics.reserved_properties'), 'value' => $operational->reservedProperties],
                        ['label' => __('reports.metrics.pending_verification_properties'), 'value' => $operational->pendingVerificationProperties],
                        ['label' => __('reports.metrics.verification_due_properties'), 'value' => $operational->verificationDueProperties],
                        ['label' => __('reports.metrics.published_listings'), 'value' => $operational->publishedListings],
                        ['label' => __('reports.metrics.pending_owner_requests'), 'value' => $operational->pendingOwnerRequests],
                        ['label' => __('reports.metrics.open_inquiries'), 'value' => $operational->openInquiries],
                        ['label' => __('reports.metrics.scheduled_viewings'), 'value' => $operational->scheduledViewings],
                        ['label' => __('reports.metrics.completed_viewings'), 'value' => $operational->completedViewings],
                        ['label' => __('reports.metrics.active_reservations'), 'value' => $operational->activeReservations],
                        ['label' => __('reports.metrics.open_deals'), 'value' => $operational->openDeals],
                        ['label' => __('reports.metrics.completed_deals'), 'value' => $operational->completedDeals],
                        ['label' => __('reports.metrics.lost_deals'), 'value' => $operational->lostDeals],
                    ] as $kpi)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $kpi['value'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($financial !== null)
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    {{ __('reports.sections.financial') }}
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['label' => __('reports.metrics.total_revenue_inflow'), 'value' => number_format((float) $financial->totalRevenueInflow, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.collected_revenue'), 'value' => number_format((float) $financial->collectedRevenue, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.outstanding_receivables'), 'value' => number_format((float) $financial->outstandingReceivables, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.commission_revenue'), 'value' => number_format((float) $financial->commissionRevenue, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.agent_commissions_payable'), 'value' => number_format((float) $financial->agentCommissionsPayable, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.broker_commissions_payable'), 'value' => number_format((float) $financial->brokerCommissionsPayable, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.marketing_expenses'), 'value' => number_format((float) $financial->marketingExpenses, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.operating_expenses'), 'value' => number_format((float) $financial->operatingExpenses, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.total_outflow'), 'value' => number_format((float) $financial->totalOutflow, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.paid_outflow'), 'value' => number_format((float) $financial->paidOutflow, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.net_profit_accrual'), 'value' => number_format((float) $financial->netProfitAccrual, 2) . ' ' . __('reports.metrics.egp')],
                        ['label' => __('reports.metrics.net_cash_flow'), 'value' => number_format((float) $financial->netCashFlow, 2) . ' ' . __('reports.metrics.egp')],
                    ] as $card)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</div>
                            <div class="mt-1 text-lg font-bold text-gray-900 dark:text-white">{{ $card['value'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($demand !== null)
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    {{ __('reports.sections.demand') }}
                </h2>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            {{ __('reports.demand.top_locations') }}
                        </h3>
                        @if ($demand->topLocations === [])
                            <p class="text-sm text-gray-500">{{ __('reports.demand.empty') }}</p>
                        @else
                            <ul class="space-y-2 text-sm">
                                @foreach ($demand->topLocations as $loc)
                                    <li class="flex items-center justify-between border-b border-gray-100 pb-1 dark:border-white/5">
                                        <span>{{ $loc['location_name'] }}</span>
                                        <span class="font-semibold">{{ $loc['demand_count'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            {{ __('reports.demand.top_categories') }}
                        </h3>
                        @if ($demand->topCategories === [])
                            <p class="text-sm text-gray-500">{{ __('reports.demand.empty') }}</p>
                        @else
                            <ul class="space-y-2 text-sm">
                                @foreach ($demand->topCategories as $cat)
                                    <li class="flex items-center justify-between border-b border-gray-100 pb-1 dark:border-white/5">
                                        <span>{{ $cat['label'] }}</span>
                                        <span class="font-semibold">{{ $cat['demand_count'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            {{ __('reports.demand.budget_brackets') }}
                        </h3>
                        <ul class="space-y-2 text-sm">
                            @foreach ($demand->budgetBrackets as $bracket)
                                <li class="flex items-center justify-between border-b border-gray-100 pb-1 dark:border-white/5">
                                    <span>{{ $bracket['label'] }}</span>
                                    <span class="font-semibold">{{ $bracket['customer_count'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>
        @endif

        @if ($agentRows !== [] || ! $this->isOwnAgentScopeOnly())
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    {{ $this->isOwnAgentScopeOnly() ? __('reports.sections.agent_own_performance') : __('reports.sections.agent_performance') }}
                </h2>

                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                    @if ($agentRows === [])
                        <p class="p-4 text-sm text-gray-500">{{ __('reports.agent_columns.empty') }}</p>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.agent') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.assigned_customers') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.open_follow_ups') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.viewings_total') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.viewings_completed') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.deals_open') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.deals_completed') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.target_deals') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.completed_deals_volume') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.target_sales_volume') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.commissions_earned') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.commissions_paid') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('reports.agent_columns.commissions_outstanding') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($agentRows as $row)
                                    <tr>
                                        <td class="px-4 py-3 font-medium">{{ $row->agentName }}</td>
                                        <td class="px-4 py-3">{{ $row->assignedCustomers }}</td>
                                        <td class="px-4 py-3">{{ $row->openFollowUps }}</td>
                                        <td class="px-4 py-3">{{ $row->viewingsTotal }}</td>
                                        <td class="px-4 py-3">{{ $row->viewingsCompleted }}</td>
                                        <td class="px-4 py-3">{{ $row->dealsOpen }}</td>
                                        <td class="px-4 py-3">{{ $row->dealsCompleted }}</td>
                                        <td class="px-4 py-3">
                                            {{ $row->targetDeals }}
                                            @if ($row->dealsAchievementPercent !== null)
                                                <span class="ms-1 text-xs text-emerald-600 dark:text-emerald-400">({{ $row->dealsAchievementPercent }}%)</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">{{ number_format((float) $row->completedDealsVolume, 2) }}</td>
                                        <td class="px-4 py-3">
                                            {{ number_format((float) $row->targetSalesVolume, 2) }}
                                            @if ($row->volumeAchievementPercent !== null)
                                                <span class="ms-1 text-xs text-emerald-600 dark:text-emerald-400">({{ $row->volumeAchievementPercent }}%)</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">{{ number_format((float) $row->commissionsEarned, 2) }}</td>
                                        <td class="px-4 py-3">{{ number_format((float) $row->commissionsPaid, 2) }}</td>
                                        <td class="px-4 py-3">{{ number_format((float) $row->commissionsOutstanding, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
