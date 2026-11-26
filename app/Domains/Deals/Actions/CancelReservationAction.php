<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Deals\Data\CancelReservationData;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Events\ReservationReleased;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Models\ReservationHistory;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CancelReservationAction
{
    public function execute(Reservation $reservation, CancelReservationData $data, User $actor): Reservation
    {
        Gate::forUser($actor)->authorize('manage', $reservation);

        $reason = trim($data->reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Cancellation reason is required.');
        }

        $cancelled = DB::transaction(function () use ($reservation, $reason, $actor): Reservation {
            /** @var Reservation $locked */
            $locked = Reservation::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(ReservationStatus::Cancelled)) {
                throw new InvalidStatusTransitionException('Only active reservations can be cancelled.');
            }

            /** @var Property $property */
            $property = Property::query()->whereKey($locked->property_id)->lockForUpdate()->firstOrFail();
            $now = now();

            $locked->forceFill([
                'status' => ReservationStatus::Cancelled,
                'released_at' => $now,
                'release_reason' => $reason,
            ])->save();

            ReservationHistory::create([
                'reservation_id' => $locked->getKey(),
                'from_status' => ReservationStatus::Active->value,
                'to_status' => ReservationStatus::Cancelled->value,
                'reason' => $reason,
                'changed_by_user_id' => $actor->getKey(),
                'metadata' => ['released_at' => $now->toIso8601String()],
                'created_at' => $now,
            ]);

            if ($property->availability_status === AvailabilityStatus::Reserved) {
                $property->forceFill([
                    'availability_status' => AvailabilityStatus::PendingVerification,
                    'verification_due_at' => $now,
                    'verification_notified_at' => null,
                    'version' => $property->version + 1,
                ])->save();
            }

            return $locked->refresh();
        });

        ReservationReleased::dispatch(
            (int) $cancelled->getKey(),
            $cancelled->property_id,
            ReservationStatus::Cancelled->value,
        );

        return $cancelled;
    }
}
