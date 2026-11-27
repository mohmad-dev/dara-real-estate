<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Property;
use App\Domains\Properties\Models\PropertyVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class VerifyPropertyAvailabilityAction
{
    public function execute(Property $property, VerifyPropertyData $data, User $actor): Property
    {
        Gate::forUser($actor)->authorize('verify', $property);

        return DB::transaction(function () use ($property, $data, $actor): Property {
            /** @var Property $locked */
            $locked = Property::query()->whereKey($property->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->availability_status->canTransitionTo($data->resultingStatus)) {
                throw new InvalidStatusTransitionException(
                    "Cannot transition availability from {$locked->availability_status->value} to {$data->resultingStatus->value}.",
                );
            }

            $now = now();
            $nextDue = $now->copy()->addHours((int) config('brokerage.verification_interval_hours', 24));
            $previous = $locked->availability_status;

            $locked->forceFill([
                'availability_status' => $data->resultingStatus,
                'last_verified_at' => $now,
                'verification_due_at' => $nextDue,
                'verified_by_user_id' => $actor->getKey(),
                'verification_notified_at' => null,
                'version' => $locked->version + 1,
            ])->save();

            PropertyVerification::create([
                'property_id' => $locked->getKey(),
                'verified_by_user_id' => $actor->getKey(),
                'trigger_type' => $data->triggerType,
                'previous_availability_status' => $previous,
                'resulting_availability_status' => $data->resultingStatus,
                'verification_method' => $data->method,
                'notes' => $data->notes,
                'verified_at' => $now,
                'next_due_at' => $nextDue,
                'created_at' => $now,
            ]);

            return $locked->refresh();
        });
    }
}
