<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class BuyerListingMatchNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $customerId,
        public readonly string $customerName,
        public readonly int $listingId,
        public readonly string $propertyCode,
        public readonly string $propertyTitleAr,
        public readonly string $askingPrice,
        public readonly int $score,
        public readonly string $triggerReason,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.buyer_listing_match.subject', [
                'property' => $this->propertyCode,
                'customer' => $this->customerName,
            ]),
            title: __('notifications.buyer_listing_match.title', [
                'property' => $this->propertyCode,
                'score' => $this->score,
            ]),
            body: __('notifications.buyer_listing_match.body', [
                'customer' => $this->customerName,
                'title' => $this->propertyTitleAr,
                'price' => number_format((float) $this->askingPrice),
                'reason' => __('notifications.buyer_listing_match.reasons.'.$this->triggerReason),
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.buyer_listing_match.title', [
                'property' => $this->propertyCode,
                'score' => $this->score,
            ]),
            body: __('notifications.buyer_listing_match.body', [
                'customer' => $this->customerName,
                'title' => $this->propertyTitleAr,
                'price' => number_format((float) $this->askingPrice),
                'reason' => __('notifications.buyer_listing_match.reasons.'.$this->triggerReason),
            ]),
            status: 'success',
            meta: [
                'event' => 'buyer_listing_match',
                'customer_id' => $this->customerId,
                'listing_id' => $this->listingId,
                'property_code' => $this->propertyCode,
                'score' => $this->score,
                'trigger_reason' => $this->triggerReason,
            ],
        );
    }
}
