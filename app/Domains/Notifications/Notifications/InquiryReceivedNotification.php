<?php

namespace App\Domains\Notifications\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

final class InquiryReceivedNotification extends BrokerageNotification
{
    public function __construct(
        public readonly int $inquiryId,
        public readonly string $inquiryTypeLabel,
        public readonly string $customerName,
        public readonly ?string $propertyCode,
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        $propertyLabel = $this->propertyCode ?? __('notifications.inquiry_received.no_property');

        return $this->buildMailMessage(
            subject: __('notifications.inquiry_received.subject', ['type' => $this->inquiryTypeLabel]),
            title: __('notifications.inquiry_received.title', ['type' => $this->inquiryTypeLabel]),
            body: __('notifications.inquiry_received.body', [
                'customer' => $this->customerName,
                'property' => $propertyLabel,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $propertyLabel = $this->propertyCode ?? __('notifications.inquiry_received.no_property');

        return $this->buildFilamentDatabaseMessage(
            title: __('notifications.inquiry_received.title', ['type' => $this->inquiryTypeLabel]),
            body: __('notifications.inquiry_received.body', [
                'customer' => $this->customerName,
                'property' => $propertyLabel,
            ]),
            status: 'info',
            meta: [
                'event' => 'inquiry_received',
                'inquiry_id' => $this->inquiryId,
                'property_code' => $this->propertyCode,
            ],
        );
    }
}
