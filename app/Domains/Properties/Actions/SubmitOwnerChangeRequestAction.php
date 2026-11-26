<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Owners\Actions\CreateOwnerRequestAction;
use App\Domains\Owners\Data\CreateOwnerRequestData;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Support\PhoneCipher;
use InvalidArgumentException;

final class SubmitOwnerChangeRequestAction
{
    public function __construct(
        private readonly CreateOwnerRequestAction $createOwnerRequest,
    ) {}

    public function execute(SubmitOwnerChangeRequestData $data): OwnerRequest
    {
        if ($data->requestType === OwnerRequestType::NewSubmission) {
            throw new InvalidArgumentException('Use the public submission workflow for new submissions.');
        }

        $phoneHash = PhoneCipher::hash(PhoneCipher::normalize($data->ownerPhone));

        /** @var ?Owner $owner */
        $owner = Owner::query()->where('phone_hash', $phoneHash)->first();

        /** @var ?Property $property */
        $property = Property::query()
            ->where('code', trim(strtoupper($data->propertyCode)))
            ->first();

        if ($owner === null || $property === null || $property->owner_id !== $owner->getKey()) {
            throw new InvalidArgumentException('No matching property found for this owner phone and property code.');
        }

        $listing = $this->resolveTargetListing($property, $data);

        if ($data->requestType === OwnerRequestType::PriceChange) {
            if ($listing === null || $data->newAskingPrice === null || bccomp($data->newAskingPrice, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Price change requests require a valid listing and a positive asking price.');
            }
        }

        if ($data->requestType === OwnerRequestType::RemoveListing && $listing === null) {
            throw new InvalidArgumentException('No matching listing found to remove.');
        }

        if ($data->requestType === OwnerRequestType::UpdateDetails && blank($data->newTitleAr) && blank($data->newDescriptionAr) && blank($data->notes)) {
            throw new InvalidArgumentException('Update details requests require at least one field to update.');
        }

        return $this->createOwnerRequest->execute(new CreateOwnerRequestData(
            ownerId: $owner->getKey(),
            propertyId: $property->getKey(),
            requestType: $data->requestType,
            payload: array_filter([
                'property_code' => $property->code,
                'offer_type' => ($data->offerType ?? $listing?->offer_type)?->value,
                'new_asking_price' => $data->newAskingPrice,
                'new_title_ar' => $data->newTitleAr,
                'new_description_ar' => $data->newDescriptionAr,
                'notes' => $data->notes,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            listingId: $listing?->getKey(),
        ));
    }

    private function resolveTargetListing(Property $property, SubmitOwnerChangeRequestData $data): ?Listing
    {
        $query = $property->listings()->orderByDesc('id');

        if ($data->offerType !== null) {
            $query->where('offer_type', $data->offerType->value);
        }

        /** @var ?Listing */
        return $query->first();
    }
}
