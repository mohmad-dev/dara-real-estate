<?php

namespace App\Domains\Customers\Queries;

use App\Domains\Customers\Data\AgentMatchItemData;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Models\Customer;
use App\Domains\Properties\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class FindMatchingListingsForAgentQuery
{
    public function __construct(
        private readonly FindMatchingCustomersForListingQuery $matcher,
    ) {}

    /**
     * @return list<AgentMatchItemData>
     */
    public function execute(User $actor, int $limit = 30): array
    {
        Gate::forUser($actor)->authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->visibleTo($actor)
            ->where('status', '!=', CustomerStatus::Archived->value)
            ->get();

        if ($customers->isEmpty()) {
            return [];
        }

        $listings = Listing::query()
            ->publiclyVisible()
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $results = [];

        foreach ($listings as $listing) {
            foreach ($customers as $customer) {
                $match = $this->matcher->scoreMatch($customer, $listing);
                if ($match !== null) {
                    $results[] = new AgentMatchItemData(
                        match: $match,
                        listing: $listing,
                    );
                }
            }
        }

        usort(
            $results,
            static fn (AgentMatchItemData $a, AgentMatchItemData $b): int => $b->match->score <=> $a->match->score,
        );

        return array_slice($results, 0, max(1, $limit));
    }
}
