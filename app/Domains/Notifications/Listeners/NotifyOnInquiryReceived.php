<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Customers\Events\InquiryReceived;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Notifications\Notifications\InquiryReceivedNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use Illuminate\Support\Facades\Notification;

final class NotifyOnInquiryReceived
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function handle(InquiryReceived $event): void
    {
        $inquiry = Inquiry::query()
            ->with(['customer', 'property', 'assignedAgent'])
            ->find($event->inquiryId);

        if ($inquiry === null || $inquiry->customer === null) {
            return;
        }

        $targets = $this->recipients->forInquiry($inquiry);
        if ($targets->isEmpty()) {
            return;
        }

        Notification::send(
            $targets,
            new InquiryReceivedNotification(
                inquiryId: (int) $inquiry->getKey(),
                inquiryTypeLabel: $inquiry->inquiry_type->label(),
                customerName: $inquiry->customer->name,
                propertyCode: $inquiry->property?->code,
            ),
        );
    }
}
