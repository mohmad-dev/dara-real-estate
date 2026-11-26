<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class OwnerRequestSubmittedNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $ownerRequestId,
        public readonly string $trackingCode,
        public readonly string $propertyCode,
        public readonly string $requestTypeLabel,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.owner_request_submitted.subject', ['tracking_code' => $this->trackingCode]),
            title: __('notifications.owner_request_submitted.title', ['tracking_code' => $this->trackingCode]),
            body: __('notifications.owner_request_submitted.body', [
                'type' => $this->requestTypeLabel,
                'property' => $this->propertyCode,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.owner_request_submitted.title', ['tracking_code' => $this->trackingCode]),
            body: __('notifications.owner_request_submitted.body', [
                'type' => $this->requestTypeLabel,
                'property' => $this->propertyCode,
            ]),
            status: 'info',
            meta: [
                'event' => 'owner_request_submitted',
                'owner_request_id' => $this->ownerRequestId,
                'tracking_code' => $this->trackingCode,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
