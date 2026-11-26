<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Notifications\Notifications\FollowUpDueReminderNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

final class SendFollowUpRemindersAction
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function execute(?CarbonInterface $asOf = null): int
    {
        $now = $asOf ?? now();

        $interactions = CustomerInteraction::query()
            ->with(['customer.assignedAgent', 'user'])
            ->openFollowUps()
            ->where('next_follow_up_at', '<=', $now)
            ->get();

        $sentCount = 0;

        foreach ($interactions as $interaction) {
            if ($interaction->customer === null || $interaction->next_follow_up_at === null) {
                continue;
            }

            $targets = $this->recipients->forFollowUpReminder($interaction);
            if ($targets->isEmpty()) {
                continue;
            }

            $dedupeKey = sprintf(
                'notifications:follow_up_reminder:%d:%s',
                $interaction->getKey(),
                $now->format('Y-m-d'),
            );

            if (! Cache::add($dedupeKey, true, $now->copy()->addDay())) {
                continue;
            }

            Notification::send(
                $targets,
                new FollowUpDueReminderNotification(
                    interactionId: (int) $interaction->getKey(),
                    customerId: $interaction->customer_id,
                    customerName: $interaction->customer->name,
                    channelLabel: $interaction->channel->label(),
                    dueAt: $interaction->next_follow_up_at->format('Y-m-d H:i'),
                    summary: $interaction->summary,
                ),
            );

            $sentCount++;
        }

        return $sentCount;
    }
}
