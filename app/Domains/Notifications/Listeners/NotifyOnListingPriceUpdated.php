<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Notifications\Notifications\ListingPriceUpdatedNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Models\Listing;
use Illuminate\Support\Facades\Notification;

final class NotifyOnListingPriceUpdated
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function handle(ListingPriceUpdated $event): void
    {
        $listing = Listing::query()
            ->with(['property.assignedAgent'])
            ->find($event->listingId);

        if ($listing === null || $listing->property === null) {
            return;
        }

        $targets = $this->recipients->forListingPriceUpdate($listing->property);
        if ($targets->isEmpty()) {
            return;
        }

        Notification::send(
            $targets,
            new ListingPriceUpdatedNotification(
                listingId: (int) $listing->getKey(),
                propertyCode: $listing->property->code,
                offerTypeLabel: $listing->offer_type->label(),
                previousPrice: $event->previousPrice,
                newPrice: $event->newPrice,
            ),
        );
    }
}
