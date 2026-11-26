<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Data\RecordConsentData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\ConsentPurpose;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Events\InquiryReceived;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateInquiryAction
{
    public function __construct(
        private readonly UpsertCustomerAction $upsertCustomer,
        private readonly RecordConsentAction $recordConsent,
    ) {}

    public function execute(CreateInquiryData $data, ?User $actor = null): Inquiry
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('create', Inquiry::class);
        } elseif (! $data->contactConsentGranted) {
            throw new InvalidArgumentException('Contact request consent is required.');
        }

        $propertyId = $data->propertyId;
        if ($data->listingId !== null) {
            /** @var Listing $listing */
            $listing = Listing::query()->findOrFail($data->listingId);
            if ($propertyId !== null && $listing->property_id !== $propertyId) {
                throw new InvalidArgumentException('Listing does not belong to the specified property.');
            }
            $propertyId ??= $listing->property_id;
        } elseif ($propertyId !== null) {
            Property::query()->findOrFail($propertyId);
        }

        $source = $data->source ?? match ($data->inquiryType) {
            InquiryType::ViewingRequest => CustomerSource::WebsiteViewing,
            InquiryType::CallbackRequest => CustomerSource::WebsiteCallback,
            InquiryType::General => CustomerSource::WalkIn,
        };

        $inquiry = DB::transaction(function () use ($data, $actor, $source, $propertyId): Inquiry {
            $customer = $this->upsertCustomer->execute(
                new UpsertCustomerData(
                    name: $data->customerName,
                    phone: $data->customerPhone,
                    source: $source,
                    preferredContactChannel: $data->preferredContactChannel,
                ),
                $actor,
            );

            if ($data->captureConsents) {
                $this->recordConsent->execute(new RecordConsentData(
                    phone: $data->customerPhone,
                    purpose: ConsentPurpose::ContactRequest,
                    granted: $data->contactConsentGranted,
                    privacyNoticeVersion: $data->privacyNoticeVersion,
                    customerId: $customer->getKey(),
                    sourceIp: $data->sourceIp,
                ));

                $this->recordConsent->execute(new RecordConsentData(
                    phone: $data->customerPhone,
                    purpose: ConsentPurpose::Marketing,
                    granted: $data->marketingConsentGranted,
                    privacyNoticeVersion: $data->privacyNoticeVersion,
                    customerId: $customer->getKey(),
                    sourceIp: $data->sourceIp,
                ));
            }

            $assignedAgentId = $customer->assigned_agent_id;

            return Inquiry::create([
                'customer_id' => $customer->getKey(),
                'property_id' => $propertyId,
                'listing_id' => $data->listingId,
                'inquiry_type' => $data->inquiryType,
                'preferred_date' => $data->preferredDate,
                'message' => $data->message,
                'assigned_agent_id' => $assignedAgentId,
                'status' => $assignedAgentId !== null ? InquiryStatus::Assigned : InquiryStatus::New,
            ]);
        });

        InquiryReceived::dispatch(
            (int) $inquiry->getKey(),
            $inquiry->customer_id,
            $inquiry->property_id,
            $inquiry->inquiry_type->value,
        );

        return $inquiry;
    }
}
