<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Events\ReservationReleased;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Models\ReservationHistory;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Models\Property;
use Illuminate\Support\Facades\DB;

final class ExpireReservationsAction
{
    public function execute(): int
    {
        $now = now();
        $expiredIds = Reservation::query()
            ->where('status', ReservationStatus::Active->value)
            ->where('expires_at', '<=', $now)
            ->pluck('id')
            ->all();

        $count = 0;

        foreach ($expiredIds as $id) {
            $released = DB::transaction(function () use ($id): ?Reservation {
                /** @var ?Reservation $locked */
                $locked = Reservation::query()->whereKey($id)->lockForUpdate()->first();
                if ($locked === null || $locked->status !== ReservationStatus::Active || $locked->expires_at->isFuture()) {
                    return null;
                }

                /** @var Property $property */
                $property = Property::query()->whereKey($locked->property_id)->lockForUpdate()->firstOrFail();
                $releasedAt = now();

                $locked->forceFill([
                    'status' => ReservationStatus::Expired,
                    'released_at' => $releasedAt,
                    'release_reason' => 'Reservation expired automatically.',
                ])->save();

                ReservationHistory::create([
                    'reservation_id' => $locked->getKey(),
                    'from_status' => ReservationStatus::Active->value,
                    'to_status' => ReservationStatus::Expired->value,
                    'reason' => 'Reservation expired automatically.',
                    'changed_by_user_id' => null,
                    'metadata' => ['expired_at' => $releasedAt->toIso8601String()],
                    'created_at' => $releasedAt,
                ]);

                if ($property->availability_status === AvailabilityStatus::Reserved) {
                    $property->forceFill([
                        'availability_status' => AvailabilityStatus::PendingVerification,
                        'verification_due_at' => $releasedAt,
                        'verification_notified_at' => null,
                        'version' => $property->version + 1,
                    ])->save();
                }

                return $locked;
            });

            if ($released !== null) {
                ReservationReleased::dispatch(
                    (int) $released->getKey(),
                    $released->property_id,
                    ReservationStatus::Expired->value,
                );
                $count++;
            }
        }

        return $count;
    }
}
