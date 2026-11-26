<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class ListingPriceUpdatedNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $listingId,
        public readonly string $propertyCode,
        public readonly string $offerTypeLabel,
        public readonly string $previousPrice,
        public readonly string $newPrice,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.listing_price_updated.subject', ['property' => $this->propertyCode]),
            title: __('notifications.listing_price_updated.title', ['property' => $this->propertyCode]),
            body: __('notifications.listing_price_updated.body', [
                'offer_type' => $this->offerTypeLabel,
                'previous_price' => $this->previousPrice,
                'new_price' => $this->newPrice,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.listing_price_updated.title', ['property' => $this->propertyCode]),
            body: __('notifications.listing_price_updated.body', [
                'offer_type' => $this->offerTypeLabel,
                'previous_price' => $this->previousPrice,
                'new_price' => $this->newPrice,
            ]),
            status: 'warning',
            meta: [
                'event' => 'listing_price_updated',
                'listing_id' => $this->listingId,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
