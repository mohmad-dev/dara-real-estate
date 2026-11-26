<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Data\ReservePropertyData;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Events\PropertyReserved;
use App\Domains\Deals\Exceptions\PropertyAlreadyReservedException;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Models\ReservationHistory;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ReservePropertyAction
{
    public function execute(ReservePropertyData $data, User $actor): Reservation
    {
        Gate::forUser($actor)->authorize('create', Reservation::class);

        if (bccomp($data->depositAmount, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Deposit amount cannot be negative.');
        }

        if (trim($data->reason) === '') {
            throw new InvalidArgumentException('Reservation reason is required.');
        }

        if ($data->expiresAt->lessThanOrEqualTo(now())) {
            throw new InvalidArgumentException('Reservation expiration must be in the future.');
        }

        Customer::query()->findOrFail($data->customerId);

        try {
            $reservation = DB::transaction(function () use ($data, $actor): Reservation {
                /** @var Property $property */
                $property = Property::query()->whereKey($data->propertyId)->lockForUpdate()->firstOrFail();

                if ($property->availability_status !== AvailabilityStatus::Available) {
                    throw new PropertyAlreadyReservedException(
                        "Property {$property->code} is not available for reservation (current status: {$property->availability_status->value}).",
                    );
                }

                $now = now();
                $reservation = Reservation::create([
                    'property_id' => $property->getKey(),
                    'deal_id' => $data->dealId,
                    'customer_id' => $data->customerId,
                    'created_by_user_id' => $actor->getKey(),
                    'deposit_amount' => $data->depositAmount,
                    'status' => ReservationStatus::Active,
                    'reason' => trim($data->reason),
                    'expires_at' => $data->expiresAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                ReservationHistory::create([
                    'reservation_id' => $reservation->getKey(),
                    'from_status' => null,
                    'to_status' => ReservationStatus::Active->value,
                    'reason' => trim($data->reason),
                    'changed_by_user_id' => $actor->getKey(),
                    'metadata' => ['deposit_amount' => $data->depositAmount],
                    'created_at' => $now,
                ]);

                $property->forceFill([
                    'availability_status' => AvailabilityStatus::Reserved,
                    'version' => $property->version + 1,
                ])->save();

                return $reservation;
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ((string) $e->getCode() === '23505') {
                throw new PropertyAlreadyReservedException('An active reservation already exists for this property.', 0, $e);
            }

            throw $e;
        }

        PropertyReserved::dispatch(
            (int) $reservation->getKey(),
            $reservation->property_id,
            $reservation->customer_id,
            $reservation->expires_at->toIso8601String(),
        );

        return $reservation;
    }
}
