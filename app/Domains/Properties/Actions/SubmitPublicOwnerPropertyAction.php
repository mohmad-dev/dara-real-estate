<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Owners\Actions\CreateOwnerRequestAction;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\CreateOwnerRequestData;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\SubmitPublicOwnerPropertyData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SubmitPublicOwnerPropertyAction
{
    public function __construct(
        private readonly UpsertOwnerAction $upsertOwner,
        private readonly CreatePropertyAction $createProperty,
        private readonly AttachPropertyMediaAction $attachPropertyMedia,
        private readonly CreateOwnerRequestAction $createOwnerRequest,
    ) {}

    public function execute(SubmitPublicOwnerPropertyData $data): OwnerRequest
    {
        if (! $data->ownerConsentGranted) {
            throw new InvalidArgumentException('Owner submission consent must be granted.');
        }

        $this->validateListingPayload($data);

        return DB::transaction(function () use ($data): OwnerRequest {
            $owner = $this->upsertOwner->execute(new UpsertOwnerData(
                name: $data->ownerName,
                phone: $data->ownerPhone,
                ownerType: $data->ownerType,
                secondaryPhone: $data->ownerSecondaryPhone,
            ));

            $now = now();
            $sourceIpHash = filled($data->sourceIp)
                ? hash_hmac('sha256', (string) $data->sourceIp, (string) config('brokerage.phone_hmac_key', ''))
                : null;

            DB::table('consents')->insert([
                [
                    'customer_id' => null,
                    'owner_id' => $owner->getKey(),
                    'phone_hash' => $owner->phone_hash,
                    'purpose' => 'owner_submission',
                    'granted' => true,
                    'privacy_notice_version' => $data->privacyNoticeVersion,
                    'source_ip_hash' => $sourceIpHash,
                    'captured_at' => $now,
                    'created_at' => $now,
                ],
                [
                    'customer_id' => null,
                    'owner_id' => $owner->getKey(),
                    'phone_hash' => $owner->phone_hash,
                    'purpose' => 'marketing',
                    'granted' => $data->marketingConsentGranted,
                    'privacy_notice_version' => $data->privacyNoticeVersion,
                    'source_ip_hash' => $sourceIpHash,
                    'captured_at' => $now,
                    'created_at' => $now,
                ],
            ]);

            $property = $this->createProperty->execute(new CreatePropertyData(
                sourceType: PropertySourceType::DirectOwner,
                locationId: $data->locationId,
                category: $data->category,
                areaSqm: $data->areaSqm,
                finishingStatus: $data->finishingStatus,
                titleAr: $data->titleAr,
                descriptionAr: $data->descriptionAr,
                addressDetailsAr: $data->addressDetailsAr,
                roomsCount: $data->roomsCount,
                bathroomsCount: $data->bathroomsCount,
                floorNumber: $data->floorNumber,
                totalFloors: $data->totalFloors,
                ownerId: $owner->getKey(),
            ));

            $listing = Listing::create([
                'property_id' => $property->getKey(),
                'offer_type' => $data->offerType,
                'asking_price' => $data->askingPrice,
                'currency' => 'EGP',
                'accepts_cash' => $data->offerType === OfferType::Sale ? $data->acceptsCash : true,
                'cash_price' => $data->offerType === OfferType::Sale ? $data->cashPrice : null,
                'accepts_installments' => $data->offerType === OfferType::Sale ? $data->acceptsInstallments : false,
                'rent_period' => $data->offerType === OfferType::Rent ? $data->rentPeriod : null,
                'is_negotiable' => $data->isNegotiable,
                'discloses_active_tenancy' => false,
                'review_status' => ReviewStatus::Pending,
                'publication_status' => PublicationStatus::Draft,
                'version' => 1,
            ]);

            foreach ($data->photos as $photo) {
                $this->attachPropertyMedia->execute(
                    $property,
                    $photo,
                    AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS,
                );
            }

            return $this->createOwnerRequest->execute(new CreateOwnerRequestData(
                ownerId: $owner->getKey(),
                propertyId: $property->getKey(),
                requestType: OwnerRequestType::NewSubmission,
                payload: [
                    'property_code' => $property->code,
                    'title_ar' => $property->title_ar,
                    'offer_type' => $data->offerType->value,
                    'asking_price' => $data->askingPrice,
                    'photos_count' => count($data->photos),
                ],
                listingId: $listing->getKey(),
            ));
        });
    }

    private function validateListingPayload(SubmitPublicOwnerPropertyData $data): void
    {
        if (bccomp($data->askingPrice, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Asking price must be positive.');
        }

        if ($data->offerType === OfferType::Rent) {
            if ($data->rentPeriod === null || $data->acceptsInstallments) {
                throw new InvalidArgumentException('Rent listings require a rent period and cannot accept installments.');
            }
        } elseif (! $data->acceptsCash && ! $data->acceptsInstallments) {
            throw new InvalidArgumentException('Sale listings must accept cash or installments.');
        }
    }
}
