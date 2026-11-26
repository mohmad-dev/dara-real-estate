<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Deals\Data\CompleteDealData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Events\DealCompleted;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Models\ReservationHistory;
use App\Domains\Deals\Support\CommissionSnapshotCalculator;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CompleteDealAction
{
    public function __construct(
        private readonly VerifyPropertyAvailabilityAction $verifyAvailability,
        private readonly TransitionListingStatusAction $transitionListingStatus,
    ) {}

    public function execute(Deal $deal, CompleteDealData $data, User $actor): Deal
    {
        Gate::forUser($actor)->authorize('update', $deal);

        $completed = DB::transaction(function () use ($deal, $data, $actor): Deal {
            /** @var Deal $locked */
            $locked = Deal::query()->whereKey($deal->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->version !== $data->expectedVersion) {
                throw new StaleVersionException('deal');
            }

            if (! $locked->pipeline_status->canTransitionTo(DealStatus::Completed)) {
                throw new InvalidStatusTransitionException('Only an agreed deal can be completed.');
            }

            $finalPrice = $data->agreedPrice ?? $locked->agreed_price;
            if ($finalPrice === null || bccomp($finalPrice, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('A positive agreed price is required to complete a deal.');
            }

            /** @var Property $property */
            $property = Property::query()->whereKey($locked->property_id)->lockForUpdate()->firstOrFail();

            $this->convertActiveReservation($property, $locked, $actor);

            $isRentDeal = $locked->payment_mode === PaymentMode::Rent;
            $targetAvailability = $isRentDeal ? AvailabilityStatus::Rented : AvailabilityStatus::Sold;

            $this->verifyAvailability->execute(
                $property,
                new VerifyPropertyData(
                    resultingStatus: $targetAvailability,
                    triggerType: VerificationTrigger::ManualCheck,
                    method: VerificationMethod::DocumentCheck,
                    notes: $data->notes ?? "Completed deal {$locked->code}",
                ),
                $actor,
            );

            $property->refresh();
            $this->updatePropertyListings($property, $isRentDeal, $actor);

            $snapshot = CommissionSnapshotCalculator::recalculate($locked->commission_snapshot, $finalPrice);

            $locked->forceFill([
                'pipeline_status' => DealStatus::Completed,
                'agreed_price' => $finalPrice,
                'commission_snapshot' => $snapshot,
                'completed_at' => now(),
                'version' => $locked->version + 1,
            ])->save();

            return $locked->refresh();
        });

        DealCompleted::dispatch(
            (int) $completed->getKey(),
            $completed->code,
            $completed->property_id,
            $completed->payment_mode->value,
            (string) $completed->agreed_price,
        );

        return $completed;
    }

    private function convertActiveReservation(Property $property, Deal $deal, User $actor): void
    {
        /** @var ?Reservation $reservation */
        $reservation = Reservation::query()
            ->where('property_id', $property->getKey())
            ->where('status', ReservationStatus::Active->value)
            ->lockForUpdate()
            ->first();

        if ($reservation === null) {
            return;
        }

        $now = now();
        $reservation->forceFill([
            'deal_id' => $reservation->deal_id ?? $deal->getKey(),
            'status' => ReservationStatus::Converted,
            'released_at' => $now,
            'release_reason' => "Converted via deal {$deal->code}",
        ])->save();

        ReservationHistory::create([
            'reservation_id' => $reservation->getKey(),
            'from_status' => ReservationStatus::Active->value,
            'to_status' => ReservationStatus::Converted->value,
            'reason' => "Converted via deal {$deal->code}",
            'changed_by_user_id' => $actor->getKey(),
            'metadata' => ['deal_id' => $deal->getKey(), 'deal_code' => $deal->code],
            'created_at' => $now,
        ]);
    }

    private function updatePropertyListings(Property $property, bool $isRentDeal, User $actor): void
    {
        foreach ($property->listings()->get() as $listing) {
            if (! $isRentDeal) {
                $target = match ($listing->publication_status) {
                    PublicationStatus::Published, PublicationStatus::Hidden => PublicationStatus::Closed,
                    PublicationStatus::Draft => PublicationStatus::Removed,
                    default => null,
                };

                if ($target !== null) {
                    $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                        targetStatus: $target,
                        expectedVersion: $listing->version,
                        reason: 'sale_completed',
                    ), $actor);
                }

                continue;
            }

            if ($listing->offer_type === OfferType::Rent) {
                $target = match ($listing->publication_status) {
                    PublicationStatus::Published, PublicationStatus::Hidden => PublicationStatus::Closed,
                    PublicationStatus::Draft => PublicationStatus::Removed,
                    default => null,
                };

                if ($target !== null) {
                    $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                        targetStatus: $target,
                        expectedVersion: $listing->version,
                        reason: 'rental_completed',
                    ), $actor);
                }

                continue;
            }

            if (
                $listing->publication_status === PublicationStatus::Published
                && (! $property->owner_authorizes_sale_while_rented || ! $listing->discloses_active_tenancy)
            ) {
                $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                    targetStatus: PublicationStatus::Hidden,
                    expectedVersion: $listing->version,
                    reason: 'Rental completed without active-tenancy disclosure on sale listing.',
                ), $actor);
            }
        }
    }
}
