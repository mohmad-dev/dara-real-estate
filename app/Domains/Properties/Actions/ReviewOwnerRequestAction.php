<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Events\OwnerRequestReviewed;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Data\ReviewOwnerRequestData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Data\UpdatePropertyData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ReviewOwnerRequestAction
{
    public function __construct(
        private readonly ReviewPropertyAction $reviewProperty,
        private readonly ApproveListingAction $approveListing,
        private readonly SaveListingAction $saveListing,
        private readonly TransitionListingStatusAction $transitionListingStatus,
        private readonly VerifyPropertyAvailabilityAction $verifyAvailability,
        private readonly UpdatePropertyAction $updateProperty,
    ) {}

    public function execute(OwnerRequest $ownerRequest, ReviewOwnerRequestData $data, User $actor): OwnerRequest
    {
        Gate::forUser($actor)->authorize('review', $ownerRequest);

        if (! $data->approved && blank($data->reviewNotes)) {
            throw new InvalidArgumentException('Review notes are required when rejecting an owner request.');
        }

        $reviewed = DB::transaction(function () use ($ownerRequest, $data, $actor): OwnerRequest {
            /** @var OwnerRequest $locked */
            $locked = OwnerRequest::query()->whereKey($ownerRequest->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== OwnerRequestStatus::Pending) {
                throw new InvalidStatusTransitionException('This owner request has already been reviewed.');
            }

            /** @var Property $property */
            $property = Property::query()->whereKey($locked->property_id)->lockForUpdate()->firstOrFail();

            if (! $data->approved) {
                if ($locked->request_type === OwnerRequestType::NewSubmission && $property->review_status === ReviewStatus::Pending) {
                    $this->reviewProperty->execute($property, new ReviewPropertyData(
                        status: ReviewStatus::Rejected,
                        rejectionReason: (string) $data->reviewNotes,
                        verificationMethod: VerificationMethod::OwnerCall,
                    ), $actor);
                }

                return $this->finalizeRequest($locked, OwnerRequestStatus::Rejected, $data->reviewNotes, $actor);
            }

            $this->applyApprovedRequest($locked, $property, $data, $actor);

            return $this->finalizeRequest($locked, OwnerRequestStatus::Approved, $data->reviewNotes, $actor);
        });

        OwnerRequestReviewed::dispatch(
            (int) $reviewed->getKey(),
            $reviewed->tracking_code,
            $reviewed->status->value,
            (int) $actor->getKey(),
        );

        return $reviewed;
    }

    private function applyApprovedRequest(
        OwnerRequest $locked,
        Property $property,
        ReviewOwnerRequestData $data,
        User $actor,
    ): void {
        match ($locked->request_type) {
            OwnerRequestType::NewSubmission => $this->handleNewSubmission($locked, $property, $data, $actor),
            OwnerRequestType::PriceChange => $this->handlePriceChange($locked, $actor),
            OwnerRequestType::ReportSold => $this->handleReportSold($property, $data->reviewNotes, $actor),
            OwnerRequestType::ReportRented => $this->handleReportRented($property, $data->reviewNotes, $actor),
            OwnerRequestType::RemoveListing => $this->handleRemoveListing($locked, $data->reviewNotes, $actor),
            OwnerRequestType::UpdateDetails => $this->handleUpdateDetails($locked, $property, $actor),
        };
    }

    private function handleNewSubmission(
        OwnerRequest $locked,
        Property $property,
        ReviewOwnerRequestData $data,
        User $actor,
    ): void {
        if ($property->review_status === ReviewStatus::Pending) {
            $property = $this->reviewProperty->execute($property, new ReviewPropertyData(
                status: ReviewStatus::Approved,
                verificationMethod: VerificationMethod::OwnerCall,
                notes: $data->reviewNotes,
            ), $actor);
        }

        if ($locked->listing_id === null) {
            return;
        }

        /** @var Listing $listing */
        $listing = Listing::query()->whereKey($locked->listing_id)->lockForUpdate()->firstOrFail();

        if ($listing->review_status === ReviewStatus::Pending) {
            $listing = $this->approveListing->execute($listing, $actor);
        }

        if ($data->publishListingOnApproval && $listing->publication_status === PublicationStatus::Draft) {
            $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                targetStatus: PublicationStatus::Published,
                expectedVersion: $listing->version,
            ), $actor);
        }
    }

    private function handlePriceChange(OwnerRequest $locked, User $actor): void
    {
        if ($locked->listing_id === null) {
            throw new InvalidArgumentException('Price change request is missing a target listing.');
        }

        $newPrice = $locked->payload['new_asking_price'] ?? null;
        if (! is_string($newPrice) && ! is_numeric($newPrice)) {
            throw new InvalidArgumentException('Price change request is missing a valid asking price.');
        }

        /** @var Listing $listing */
        $listing = Listing::query()->whereKey($locked->listing_id)->lockForUpdate()->firstOrFail();

        $this->saveListing->execute(
            $listing->property,
            new SaveListingData(
                offerType: $listing->offer_type,
                askingPrice: number_format((float) $newPrice, 2, '.', ''),
                acceptsCash: $listing->accepts_cash,
                cashPrice: $listing->cash_price,
                acceptsInstallments: $listing->accepts_installments,
                rentPeriod: $listing->rent_period,
                isNegotiable: $listing->is_negotiable,
                disclosesActiveTenancy: $listing->discloses_active_tenancy,
                tenancyDisclosureSummary: $listing->tenancy_disclosure_summary,
                expectedVersion: $listing->version,
            ),
            $actor,
            $listing,
        );
    }

    private function handleReportSold(Property $property, ?string $notes, User $actor): void
    {
        if ($property->availability_status !== AvailabilityStatus::Sold) {
            $this->verifyAvailability->execute($property, new VerifyPropertyData(
                resultingStatus: AvailabilityStatus::Sold,
                triggerType: VerificationTrigger::OwnerRequest,
                method: VerificationMethod::OwnerCall,
                notes: $notes,
            ), $actor);
        }

        foreach ($property->listings()->get() as $listing) {
            $target = match ($listing->publication_status) {
                PublicationStatus::Published, PublicationStatus::Hidden => PublicationStatus::Closed,
                PublicationStatus::Draft => PublicationStatus::Removed,
                default => null,
            };

            if ($target === null) {
                continue;
            }

            $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                targetStatus: $target,
                expectedVersion: $listing->version,
                reason: $notes ?? 'Owner reported property as sold.',
            ), $actor);
        }
    }

    private function handleReportRented(Property $property, ?string $notes, User $actor): void
    {
        if ($property->availability_status !== AvailabilityStatus::Rented) {
            $this->verifyAvailability->execute($property, new VerifyPropertyData(
                resultingStatus: AvailabilityStatus::Rented,
                triggerType: VerificationTrigger::OwnerRequest,
                method: VerificationMethod::OwnerCall,
                notes: $notes,
            ), $actor);
        }

        foreach ($property->listings()->get() as $listing) {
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
                        reason: $notes ?? 'Owner reported property as rented.',
                    ), $actor);
                }

                continue;
            }

            $property->refresh();
            if (
                $listing->publication_status === PublicationStatus::Published
                && (! $property->owner_authorizes_sale_while_rented || ! $listing->discloses_active_tenancy)
            ) {
                $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
                    targetStatus: PublicationStatus::Hidden,
                    expectedVersion: $listing->version,
                    reason: 'Property rented without active-tenancy disclosure on sale listing.',
                ), $actor);
            }
        }
    }

    private function handleRemoveListing(OwnerRequest $locked, ?string $notes, User $actor): void
    {
        if ($locked->listing_id === null) {
            return;
        }

        /** @var Listing $listing */
        $listing = Listing::query()->whereKey($locked->listing_id)->lockForUpdate()->firstOrFail();

        if (! $listing->publication_status->canTransitionTo(PublicationStatus::Removed)) {
            return;
        }

        $this->transitionListingStatus->execute($listing, new TransitionListingStatusData(
            targetStatus: PublicationStatus::Removed,
            expectedVersion: $listing->version,
            reason: $notes ?? 'Removed at owner request.',
        ), $actor);
    }

    private function handleUpdateDetails(OwnerRequest $locked, Property $property, User $actor): void
    {
        $titleAr = isset($locked->payload['new_title_ar']) && is_string($locked->payload['new_title_ar']) && $locked->payload['new_title_ar'] !== ''
            ? $locked->payload['new_title_ar']
            : $property->title_ar;

        $descriptionAr = isset($locked->payload['new_description_ar']) && is_string($locked->payload['new_description_ar']) && $locked->payload['new_description_ar'] !== ''
            ? $locked->payload['new_description_ar']
            : $property->description_ar;

        $internalNotes = $property->internal_notes;
        if (isset($locked->payload['notes']) && is_string($locked->payload['notes']) && $locked->payload['notes'] !== '') {
            $internalNotes = trim(($property->internal_notes ? $property->internal_notes."\n" : '').$locked->payload['notes']);
        }

        $this->updateProperty->execute($property, new UpdatePropertyData(
            expectedVersion: $property->version,
            sourceType: $property->source_type,
            locationId: $property->location_id,
            category: $property->category,
            areaSqm: $property->area_sqm,
            finishingStatus: $property->finishing_status,
            titleAr: $titleAr,
            descriptionAr: $descriptionAr,
            addressDetailsAr: $property->address_details_ar,
            roomsCount: $property->rooms_count,
            bathroomsCount: $property->bathrooms_count,
            floorNumber: $property->floor_number,
            totalFloors: $property->total_floors,
            features: $property->features,
            ownerId: $property->owner_id,
            externalBrokerId: $property->external_broker_id,
            projectId: $property->project_id,
            assignedAgentId: $property->assigned_agent_id,
            listingAgreementRef: $property->listing_agreement_ref,
            internalNotes: $internalNotes,
            ownerAuthorizesSaleWhileRented: $property->owner_authorizes_sale_while_rented,
            leaseEndDate: $property->lease_end_date?->toDateString(),
            currentMonthlyRent: $property->current_monthly_rent,
            tenantVacatesOnSale: $property->tenant_vacates_on_sale,
            leaseTermsSummary: $property->lease_terms_summary,
        ), $actor);
    }

    private function finalizeRequest(
        OwnerRequest $locked,
        OwnerRequestStatus $status,
        ?string $notes,
        User $actor,
    ): OwnerRequest {
        $locked->forceFill([
            'status' => $status,
            'reviewed_by_user_id' => $actor->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ])->save();

        return $locked->refresh();
    }
}
