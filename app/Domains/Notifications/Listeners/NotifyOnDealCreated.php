<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Deals\Events\DealCreated;
use App\Domains\Deals\Models\Deal;
use App\Domains\Notifications\Notifications\DealCreatedNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use Illuminate\Support\Facades\Notification;

final class NotifyOnDealCreated
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function handle(DealCreated $event): void
    {
        $deal = Deal::query()
            ->with(['property', 'customer', 'assignedAgent'])
            ->find($event->dealId);

        if ($deal === null || $deal->property === null || $deal->customer === null) {
            return;
        }

        $targets = $this->recipients->forDeal($deal);
        if ($targets->isEmpty()) {
            return;
        }

        Notification::send(
            $targets,
            new DealCreatedNotification(
                dealId: (int) $deal->getKey(),
                dealCode: $deal->code,
                propertyCode: $deal->property->code,
                customerName: $deal->customer->name,
            ),
        );
    }
}
