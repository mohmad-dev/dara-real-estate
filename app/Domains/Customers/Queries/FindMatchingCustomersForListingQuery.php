<?php

namespace App\Domains\Customers\Queries;

use App\Domains\Customers\Data\BuyerListingMatchData;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Models\Customer;
use App\Domains\Properties\Models\Listing;
use App\Domains\Users\Enums\UserStatus;
use Illuminate\Database\Eloquent\Builder;

final class FindMatchingCustomersForListingQuery
{
    /**
     * @return list<BuyerListingMatchData>
     */
    public function execute(Listing $listing, int $limit = 25): array
    {
        if (! Listing::query()->publiclyVisible()->whereKey($listing->getKey())->exists()) {
            return [];
        }

        $listing->loadMissing('property');
        $property = $listing->property;
        if ($property === null) {
            return [];
        }

        $customers = Customer::query()
            ->where('status', '!=', CustomerStatus::Archived->value)
            ->whereHas('assignedAgent', static fn (Builder $q) => $q->where('status', UserStatus::Active->value))
            ->get();

        $matches = [];
        foreach ($customers as $customer) {
            $match = $this->scoreMatch($customer, $listing);
            if ($match !== null) {
                $matches[] = $match;
            }
        }

        usort(
            $matches,
            static fn (BuyerListingMatchData $a, BuyerListingMatchData $b): int => $b->score <=> $a->score,
        );

        return array_slice($matches, 0, max(1, $limit));
    }

    public function scoreMatch(Customer $customer, Listing $listing): ?BuyerListingMatchData
    {
        $property = $listing->property;
        if ($property === null) {
            return null;
        }

        $locationIds = array_map('intval', $customer->preferred_location_ids);
        $categories = array_map('strval', $customer->desired_categories);
        $hasBudget = $customer->budget_min !== null || $customer->budget_max !== null;

        if ($locationIds === [] && $categories === [] && ! $hasBudget) {
            return null;
        }

        $score = 0;
        $criteria = [];

        if ($locationIds !== []) {
            if (! in_array((int) $property->location_id, $locationIds, true)) {
                return null;
            }
            $score += 40;
            $criteria[] = 'location';
        }

        if ($categories !== []) {
            if (! in_array($property->category->value, $categories, true)) {
                return null;
            }
            $score += 30;
            $criteria[] = 'category';
        }

        if ($hasBudget) {
            /** @var numeric-string $askingPrice */
            $askingPrice = (string) $listing->asking_price;

            if ($customer->budget_min !== null) {
                /** @var numeric-string $minBudget */
                $minBudget = (string) $customer->budget_min;
                if (bccomp($askingPrice, $minBudget, 2) < 0) {
                    return null;
                }
            }

            if ($customer->budget_max !== null) {
                /** @var numeric-string $maxBudget */
                $maxBudget = (string) $customer->budget_max;
                if (bccomp($askingPrice, $maxBudget, 2) > 0) {
                    return null;
                }
            }

            $score += 30;
            $criteria[] = 'budget';
        }

        return new BuyerListingMatchData(
            customerId: (int) $customer->getKey(),
            customerName: $customer->name,
            customerMaskedPhone: $customer->maskedPhone(),
            assignedAgentId: $customer->assigned_agent_id,
            listingId: (int) $listing->getKey(),
            propertyId: (int) $property->getKey(),
            propertyCode: $property->code,
            propertyTitleAr: $property->title_ar,
            askingPrice: (string) $listing->asking_price,
            score: $score,
            matchedCriteria: $criteria,
        );
    }
}
