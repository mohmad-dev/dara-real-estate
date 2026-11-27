<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Events\PropertyApproved;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Property;
use App\Domains\Properties\Models\PropertyVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReviewPropertyAction
{
    public function execute(Property $property, ReviewPropertyData $data, User $actor): Property
    {
        Gate::forUser($actor)->authorize('approve', $property);

        $updated = DB::transaction(function () use ($property, $data, $actor): Property {
            /** @var Property $locked */
            $locked = Property::query()->whereKey($property->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->review_status->canTransitionTo($data->status)) {
                throw new InvalidStatusTransitionException('Invalid property review status transition.');
            }

            if ($data->status === ReviewStatus::Rejected && blank($data->rejectionReason)) {
                throw new InvalidStatusTransitionException('Rejection reason is required.');
            }

            $now = now();
            $intervalHours = (int) config('brokerage.verification_interval_hours', 24);

            $locked->review_status = $data->status;
            $locked->rejection_reason = $data->status === ReviewStatus::Rejected ? $data->rejectionReason : null;

            if ($data->status === ReviewStatus::Approved && $locked->last_verified_at === null) {
                $nextDue = $now->copy()->addHours($intervalHours);
                $locked->last_verified_at = $now;
                $locked->verification_due_at = $nextDue;
                $locked->verified_by_user_id = $actor->getKey();
                $locked->verification_notified_at = null;

                PropertyVerification::create([
                    'property_id' => $locked->getKey(),
                    'verified_by_user_id' => $actor->getKey(),
                    'trigger_type' => VerificationTrigger::InitialReview,
                    'previous_availability_status' => $locked->availability_status,
                    'resulting_availability_status' => $locked->availability_status,
                    'verification_method' => $data->verificationMethod,
                    'notes' => $data->notes,
                    'verified_at' => $now,
                    'next_due_at' => $nextDue,
                    'created_at' => $now,
                ]);
            }

            $locked->version++;
            $locked->save();

            return $locked->refresh();
        });

        if ($updated->review_status === ReviewStatus::Approved) {
            PropertyApproved::dispatch((int) $updated->getKey(), $updated->code, (int) $actor->getKey());
        }

        return $updated;
    }
}
