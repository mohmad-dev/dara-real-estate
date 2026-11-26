<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class DealCreatedNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $dealId,
        public readonly string $dealCode,
        public readonly string $propertyCode,
        public readonly string $customerName,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.deal_created.subject', [
                'code' => $this->dealCode,
                'property' => $this->propertyCode,
            ]),
            title: __('notifications.deal_created.title', ['code' => $this->dealCode]),
            body: __('notifications.deal_created.body', [
                'property' => $this->propertyCode,
                'customer' => $this->customerName,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.deal_created.title', ['code' => $this->dealCode]),
            body: __('notifications.deal_created.body', [
                'property' => $this->propertyCode,
                'customer' => $this->customerName,
            ]),
            status: 'success',
            meta: [
                'event' => 'deal_created',
                'deal_id' => $this->dealId,
                'deal_code' => $this->dealCode,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
