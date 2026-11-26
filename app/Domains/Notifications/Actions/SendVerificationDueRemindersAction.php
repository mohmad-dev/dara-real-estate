<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Notifications\Notifications\PropertyVerificationDueReminderNotification;
use App\Domains\Notifications\Support\NotificationRecipients;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Models\Property;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

final class SendVerificationDueRemindersAction
{
    public function __construct(
        private readonly NotificationRecipients $recipients,
    ) {}

    /**
     * Notify assigned staff when properties pass their 30-day verification deadline.
     * Never hides or unpublishes any listing automatically.
     */
    public function execute(?CarbonInterface $asOf = null): int
    {
        $now = $asOf ?? now();
        $cutoff = $now->copy()->subDay();

        $properties = Property::query()
            ->with('assignedAgent')
            ->whereIn('availability_status', [
                AvailabilityStatus::Available->value,
                AvailabilityStatus::PendingVerification->value,
            ])
            ->where(static function (Builder $due) use ($now): void {
                $due->whereNull('last_verified_at')
                    ->orWhere('verification_due_at', '<=', $now);
            })
            ->where(static function (Builder $notified) use ($cutoff): void {
                $notified->whereNull('verification_notified_at')
                    ->orWhere('verification_notified_at', '<=', $cutoff);
            })
            ->get();

        $sentCount = 0;

        foreach ($properties as $property) {
            $targets = $this->recipients->forVerificationReminder($property);
            if ($targets->isEmpty()) {
                continue;
            }

            Notification::send(
                $targets,
                new PropertyVerificationDueReminderNotification(
                    propertyId: (int) $property->getKey(),
                    propertyCode: $property->code,
                    propertyTitle: $property->title_ar,
                    availabilityLabel: $property->availability_status->label(),
                    dueAt: $property->verification_due_at?->format('Y-m-d H:i'),
                ),
            );

            $property->forceFill([
                'verification_notified_at' => $now,
            ])->save();

            $sentCount++;
        }

        return $sentCount;
    }
}
