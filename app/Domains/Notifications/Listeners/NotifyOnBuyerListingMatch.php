<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Customers\Queries\FindMatchingCustomersForListingQuery;
use App\Domains\Notifications\Notifications\BuyerListingMatchNotification;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Events\ListingPublished;
use App\Domains\Properties\Models\Listing;
use App\Domains\Users\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

final class NotifyOnBuyerListingMatch
{
    public function __construct(
        private readonly FindMatchingCustomersForListingQuery $matcher,
    ) {}

    public function handleListingPublished(ListingPublished $event): void
    {
        $this->dispatchMatches($event->listingId, 'published');
    }

    public function handleListingPriceUpdated(ListingPriceUpdated $event): void
    {
        /** @var numeric-string $newPrice */
        $newPrice = $event->newPrice;
        /** @var numeric-string $previousPrice */
        $previousPrice = $event->previousPrice;

        if (bccomp($newPrice, $previousPrice, 2) >= 0) {
            return;
        }

        $this->dispatchMatches($event->listingId, 'price_drop');
    }

    private function dispatchMatches(int $listingId, string $triggerReason): void
    {
        $listing = Listing::query()->with('property')->find($listingId);
        if ($listing === null) {
            return;
        }

        $matches = $this->matcher->execute($listing);
        if ($matches === []) {
            return;
        }

        $agentIds = array_values(array_unique(array_filter(
            array_map(static fn ($match): ?int => $match->assignedAgentId, $matches),
        )));

        $agents = User::query()
            ->whereIn('id', $agentIds)
            ->where('status', UserStatus::Active->value)
            ->get()
            ->keyBy('id');

        foreach ($matches as $match) {
            if ($match->assignedAgentId === null) {
                continue;
            }

            /** @var ?User $agent */
            $agent = $agents->get($match->assignedAgentId);
            if ($agent === null) {
                continue;
            }

            Notification::send(
                $agent,
                new BuyerListingMatchNotification(
                    customerId: $match->customerId,
                    customerName: $match->customerName,
                    listingId: $match->listingId,
                    propertyCode: $match->propertyCode,
                    propertyTitleAr: $match->propertyTitleAr,
                    askingPrice: $match->askingPrice,
                    score: $match->score,
                    triggerReason: $triggerReason,
                ),
            );
        }
    }
}
