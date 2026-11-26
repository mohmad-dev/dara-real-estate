<?php

namespace App\Domains\Notifications\Listeners;

use App\Domains\Notifications\Notifications\OwnerRequestSubmittedNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use App\Domains\Owners\Events\OwnerRequestSubmitted;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Models\Property;
use Illuminate\Support\Facades\Notification;

final class NotifyOnOwnerRequestSubmitted
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    public function handle(OwnerRequestSubmitted $event): void
    {
        $ownerRequest = OwnerRequest::query()->find($event->ownerRequestId);
        $property = Property::query()->with('assignedAgent')->find($event->propertyId);

        if ($ownerRequest === null || $property === null) {
            return;
        }

        $targets = $this->recipients->forOwnerRequest($ownerRequest, $property);
        if ($targets->isEmpty()) {
            return;
        }

        Notification::send(
            $targets,
            new OwnerRequestSubmittedNotification(
                ownerRequestId: (int) $ownerRequest->getKey(),
                trackingCode: $ownerRequest->tracking_code,
                propertyCode: $property->code,
                requestTypeLabel: $ownerRequest->request_type->label(),
            ),
        );
    }
}
