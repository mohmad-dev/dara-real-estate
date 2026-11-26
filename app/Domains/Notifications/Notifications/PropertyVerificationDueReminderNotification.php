<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class PropertyVerificationDueReminderNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $propertyId,
        public readonly string $propertyCode,
        public readonly string $propertyTitle,
        public readonly string $availabilityLabel,
        public readonly ?string $dueAt,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.verification_due.subject', ['property' => $this->propertyCode]),
            title: __('notifications.verification_due.title', ['property' => $this->propertyCode]),
            body: __('notifications.verification_due.body', [
                'title' => $this->propertyTitle,
                'availability' => $this->availabilityLabel,
                'due_at' => $this->dueAt ?? __('notifications.verification_due.no_due_date'),
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.verification_due.title', ['property' => $this->propertyCode]),
            body: __('notifications.verification_due.body', [
                'title' => $this->propertyTitle,
                'availability' => $this->availabilityLabel,
                'due_at' => $this->dueAt ?? __('notifications.verification_due.no_due_date'),
            ]),
            status: 'warning',
            meta: [
                'event' => 'verification_due',
                'property_id' => $this->propertyId,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
