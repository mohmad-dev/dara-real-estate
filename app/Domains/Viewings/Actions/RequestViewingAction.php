<?php

namespace App\Domains\Viewings\Actions;

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Viewings\Data\RequestViewingData;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use InvalidArgumentException;

final class RequestViewingAction
{
    public function __construct(
        private readonly CreateInquiryAction $createInquiry,
    ) {}

    public function execute(RequestViewingData $data): Inquiry
    {
        /** @var Property $property */
        $property = Property::query()->findOrFail($data->propertyId);
        $listing = $data->listingId !== null ? Listing::query()->findOrFail($data->listingId) : null;

        if ($listing !== null && $listing->property_id !== $property->getKey()) {
            throw new InvalidArgumentException('Listing does not belong to the specified property.');
        }

        if ($property->review_status !== ReviewStatus::Approved) {
            throw new ViewingBlockedByAvailabilityException('Property is not publicly approved for viewings.');
        }

        if ($listing !== null && ($listing->review_status !== ReviewStatus::Approved || $listing->publication_status !== PublicationStatus::Published)) {
            throw new ViewingBlockedByAvailabilityException('Listing is not published for public viewing requests.');
        }

        if (in_array($property->availability_status, [
            AvailabilityStatus::Reserved,
            AvailabilityStatus::PendingVerification,
            AvailabilityStatus::Sold,
        ], true)) {
            throw new ViewingBlockedByAvailabilityException('Public viewing requests are disabled while the property is reserved, pending verification, or sold.');
        }

        if ($property->availability_status === AvailabilityStatus::Rented) {
            if ($listing === null || $listing->offer_type === OfferType::Rent) {
                throw new ViewingBlockedByAvailabilityException('Public rent viewing requests are disabled while rented.');
            }

            if (! $property->owner_authorizes_sale_while_rented || ! $listing->discloses_active_tenancy) {
                throw new ViewingBlockedByAvailabilityException('Public sale viewing requests while rented require owner authorization and tenancy disclosure.');
            }
        }

        return $this->createInquiry->execute(new CreateInquiryData(
            customerName: $data->customerName,
            customerPhone: $data->customerPhone,
            inquiryType: InquiryType::ViewingRequest,
            propertyId: $property->getKey(),
            listingId: $listing?->getKey(),
            preferredDate: $data->preferredDate,
            message: $data->message,
            preferredContactChannel: $data->preferredContactChannel,
            source: CustomerSource::WebsiteViewing,
            captureConsents: true,
            contactConsentGranted: $data->contactConsentGranted,
            marketingConsentGranted: $data->marketingConsentGranted,
            privacyNoticeVersion: $data->privacyNoticeVersion,
            sourceIp: $data->sourceIp,
        ));
    }
}
