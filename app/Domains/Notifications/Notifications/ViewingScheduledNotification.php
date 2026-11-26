<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class ViewingScheduledNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $viewingId,
        public readonly string $propertyCode,
        public readonly string $customerName,
        public readonly string $scheduledAt,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.viewing_scheduled.subject', ['property' => $this->propertyCode]),
            title: __('notifications.viewing_scheduled.title', ['property' => $this->propertyCode]),
            body: __('notifications.viewing_scheduled.body', [
                'customer' => $this->customerName,
                'scheduled_at' => $this->scheduledAt,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.viewing_scheduled.title', ['property' => $this->propertyCode]),
            body: __('notifications.viewing_scheduled.body', [
                'customer' => $this->customerName,
                'scheduled_at' => $this->scheduledAt,
            ]),
            status: 'info',
            meta: [
                'event' => 'viewing_scheduled',
                'viewing_id' => $this->viewingId,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
