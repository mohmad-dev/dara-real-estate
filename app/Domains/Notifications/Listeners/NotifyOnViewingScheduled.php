<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Notifications\Notifications\ViewingScheduledNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use App\Domains\Viewings\Events\ViewingScheduled;
use App\Domains\Viewings\Models\Viewing;
use Illuminate\Support\Facades\Notification;

final class NotifyOnViewingScheduled
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function handle(ViewingScheduled $event): void
    {
        $viewing = Viewing::query()
            ->with(['property', 'customer', 'agent'])
            ->find($event->viewingId);

        if ($viewing === null || $viewing->property === null || $viewing->customer === null) {
            return;
        }

        $targets = $this->recipients->forViewing($viewing);
        if ($targets->isEmpty()) {
            return;
        }

        Notification::send(
            $targets,
            new ViewingScheduledNotification(
                viewingId: (int) $viewing->getKey(),
                propertyCode: $viewing->property->code,
                customerName: $viewing->customer->name,
                scheduledAt: $viewing->scheduled_at->format('Y-m-d H:i'),
            ),
        );
    }
}
