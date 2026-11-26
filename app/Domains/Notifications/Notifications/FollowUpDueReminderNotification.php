<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class FollowUpDueReminderNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $interactionId,
        public readonly int $customerId,
        public readonly string $customerName,
        public readonly string $channelLabel,
        public readonly string $dueAt,
        public readonly string $summary,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return $this->buildMailMessage(
            subject: __('notifications.follow_up_due.subject', ['customer' => $this->customerName]),
            title: __('notifications.follow_up_due.title', ['customer' => $this->customerName]),
            body: __('notifications.follow_up_due.body', [
                'channel' => $this->channelLabel,
                'due_at' => $this->dueAt,
                'summary' => $this->summary,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.follow_up_due.title', ['customer' => $this->customerName]),
            body: __('notifications.follow_up_due.body', [
                'channel' => $this->channelLabel,
                'due_at' => $this->dueAt,
                'summary' => $this->summary,
            ]),
            status: 'warning',
            meta: [
                'event' => 'follow_up_due',
                'interaction_id' => $this->interactionId,
                'customer_id' => $this->customerId,
            ],
        );
    }
}
