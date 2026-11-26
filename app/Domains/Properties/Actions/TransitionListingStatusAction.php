<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\ListingPublished;
use App\Domains\Properties\Exceptions\DuplicateActiveListingException;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TransitionListingStatusAction
{
    public function execute(Listing $listing, TransitionListingStatusData $data, User $actor): Listing
    {
        Gate::forUser($actor)->authorize('manage', $listing);

        if ($data->targetStatus === PublicationStatus::Published && ! $actor->can(PermissionName::PropertiesApprove->value)) {
            Gate::forUser($actor)->authorize('approve', $listing->property);
        }

        $updated = DB::transaction(function () use ($listing, $data): Listing {
            /** @var Listing $locked */
            $locked = Listing::query()->whereKey($listing->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->version !== $data->expectedVersion) {
                throw new StaleVersionException('listing');
            }

            if (! $locked->publication_status->canTransitionTo($data->targetStatus)) {
                throw new InvalidStatusTransitionException(
                    "Cannot transition listing publication from {$locked->publication_status->value} to {$data->targetStatus->value}.",
                );
            }

            if ($data->targetStatus === PublicationStatus::Published) {
                $this->assertCanPublish($locked);
            }

            $now = now();
            $locked->publication_status = $data->targetStatus;

            match ($data->targetStatus) {
                PublicationStatus::Published => $locked->published_at ??= $now,
                PublicationStatus::Hidden => $locked->hidden_reason = $data->reason,
                PublicationStatus::Closed => [
                    $locked->closed_at = $now,
                    $locked->closed_reason = $data->reason,
                ],
                PublicationStatus::Archived => $locked->archived_at = $now,
                default => null,
            };

            $locked->version++;
            $locked->save();

            return $locked->refresh();
        });

        if ($data->targetStatus === PublicationStatus::Published) {
            ListingPublished::dispatch((int) $updated->getKey(), (int) $updated->property_id);
        }

        return $updated;
    }

    private function assertCanPublish(Listing $listing): void
    {
        /** @var Property $property */
        $property = Property::query()->whereKey($listing->property_id)->lockForUpdate()->firstOrFail();

        if ($property->review_status !== ReviewStatus::Approved || $listing->review_status !== ReviewStatus::Approved) {
            throw new InvalidStatusTransitionException('Both property and listing must be approved before publishing.');
        }

        if (in_array($property->availability_status, [AvailabilityStatus::Sold, AvailabilityStatus::PendingVerification], true)) {
            throw new InvalidStatusTransitionException('Cannot publish a listing for a sold or pending-verification property.');
        }

        if ($property->availability_status === AvailabilityStatus::Rented) {
            if ($listing->offer_type === OfferType::Rent) {
                throw new InvalidStatusTransitionException('Cannot publish a rent listing while the property is rented.');
            }

            if (! $property->owner_authorizes_sale_while_rented || ! $listing->discloses_active_tenancy || blank($listing->tenancy_disclosure_summary)) {
                throw new InvalidStatusTransitionException('Publishing a sale listing on a rented property requires owner authorization and tenancy disclosure.');
            }
        }

        $duplicateExists = Listing::query()
            ->where('property_id', $listing->property_id)
            ->where('offer_type', $listing->offer_type->value)
            ->where('publication_status', PublicationStatus::Published->value)
            ->whereKeyNot($listing->getKey())
            ->exists();

        if ($duplicateExists) {
            throw new DuplicateActiveListingException;
        }
    }
}
