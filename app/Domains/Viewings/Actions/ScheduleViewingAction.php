<?php

namespace App\Domains\Viewings\Actions;

use App\Domains\Customers\Actions\UpdateInquiryStatusAction;
use App\Domains\Customers\Data\UpdateInquiryStatusData;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Events\ViewingScheduled;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ScheduleViewingAction
{
    public function __construct(
        private readonly UpdateInquiryStatusAction $updateInquiryStatus,
    ) {}

    public function execute(ScheduleViewingData $data, User $actor): Viewing
    {
        Gate::forUser($actor)->authorize('create', Viewing::class);

        $customer = Customer::query()->findOrFail($data->customerId);
        Gate::forUser($actor)->authorize('view', $customer);

        /** @var Property $property */
        $property = Property::query()->findOrFail($data->propertyId);
        $listing = $data->listingId !== null ? Listing::query()->findOrFail($data->listingId) : null;

        if ($listing !== null && $listing->property_id !== $property->getKey()) {
            throw new InvalidArgumentException('Listing does not belong to the specified property.');
        }

        $this->assertPropertyAvailableForViewing($property, $listing);

        $agentId = $data->agentId ?? $customer->assigned_agent_id ?? $actor->getKey();
        if (! User::query()->whereKey($agentId)->exists()) {
            throw new InvalidArgumentException('Assigned viewing agent not found.');
        }

        $viewing = DB::transaction(function () use ($data, $actor, $property, $listing, $customer, $agentId): Viewing {
            if ($data->inquiryId !== null) {
                /** @var Inquiry $inquiry */
                $inquiry = Inquiry::query()->findOrFail($data->inquiryId);
                if ($inquiry->customer_id !== $customer->getKey()) {
                    throw new InvalidArgumentException('Inquiry does not belong to the selected customer.');
                }

                if ($inquiry->status !== InquiryStatus::ConvertedToViewing && $inquiry->status->canTransitionTo(InquiryStatus::ConvertedToViewing)) {
                    $this->updateInquiryStatus->execute(
                        $inquiry,
                        new UpdateInquiryStatusData(status: InquiryStatus::ConvertedToViewing),
                        $actor,
                    );
                }
            }

            return Viewing::create([
                'property_id' => $property->getKey(),
                'listing_id' => $listing?->getKey(),
                'customer_id' => $customer->getKey(),
                'inquiry_id' => $data->inquiryId,
                'agent_id' => $agentId,
                'scheduled_at' => $data->scheduledAt,
                'status' => ViewingStatus::Scheduled,
                'agent_notes' => $data->agentNotes,
            ]);
        });

        ViewingScheduled::dispatch(
            (int) $viewing->getKey(),
            $viewing->property_id,
            $viewing->customer_id,
            $viewing->agent_id,
            $viewing->scheduled_at->toIso8601String(),
        );

        return $viewing;
    }

    private function assertPropertyAvailableForViewing(Property $property, ?Listing $listing): void
    {
        if ($property->review_status !== ReviewStatus::Approved) {
            throw new ViewingBlockedByAvailabilityException('Cannot schedule viewing for an unapproved property.');
        }

        if (in_array($property->availability_status, [
            AvailabilityStatus::Reserved,
            AvailabilityStatus::PendingVerification,
            AvailabilityStatus::Sold,
        ], true)) {
            throw new ViewingBlockedByAvailabilityException('Property is not available for viewings in its current availability status.');
        }

        if ($property->availability_status === AvailabilityStatus::Rented) {
            if ($listing === null || $listing->offer_type === OfferType::Rent) {
                throw new ViewingBlockedByAvailabilityException('Rent viewings are blocked while the property is rented.');
            }

            if (! $property->owner_authorizes_sale_while_rented || ! $listing->discloses_active_tenancy) {
                throw new ViewingBlockedByAvailabilityException('Sale viewings on a rented property require owner authorization and tenancy disclosure.');
            }
        }
    }
}
