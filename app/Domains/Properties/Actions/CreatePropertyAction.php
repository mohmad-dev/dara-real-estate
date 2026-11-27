<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\PropertySubmitted;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use App\Support\ArabicNormalizer;
use App\Support\PropertyCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreatePropertyAction
{
    public function execute(CreatePropertyData $data, ?User $actor = null): Property
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('create', Property::class);
        }

        $property = DB::transaction(function () use ($data, $actor): Property {
            $code = PropertyCodeGenerator::next();
            $location = Location::query()->findOrFail($data->locationId);
            $slug = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $data->titleAr), '-');
            if ($slug === '') {
                $slug = 'property';
            }

            $addressNormalized = ArabicNormalizer::normalize(trim($location->name_ar.' '.($data->addressDetailsAr ?? '')));
            $searchTextNormalized = ArabicNormalizer::normalize(implode(' ', array_filter([
                $code,
                $data->titleAr,
                $location->name_ar,
                $data->addressDetailsAr,
                $data->category->label(),
                $data->descriptionAr,
            ])));

            return Property::create([
                'code' => $code,
                'slug' => $slug,
                'source_type' => $data->sourceType,
                'owner_id' => $data->ownerId,
                'external_broker_id' => $data->externalBrokerId,
                'project_id' => $data->projectId,
                'submitted_by_user_id' => $actor?->getKey(),
                'assigned_agent_id' => $data->assignedAgentId ?? $actor?->getKey(),
                'location_id' => $data->locationId,
                'category' => $data->category,
                'area_sqm' => $data->areaSqm,
                'rooms_count' => $data->roomsCount,
                'bathrooms_count' => $data->bathroomsCount,
                'floor_number' => $data->floorNumber,
                'total_floors' => $data->totalFloors,
                'finishing_status' => $data->finishingStatus,
                'address_details_ar' => $data->addressDetailsAr,
                'address_normalized' => $addressNormalized,
                'latitude' => $data->latitude,
                'longitude' => $data->longitude,
                'title_ar' => $data->titleAr,
                'description_ar' => $data->descriptionAr,
                'features' => $data->features,
                'search_text_normalized' => $searchTextNormalized,
                'listing_agreement_ref' => $data->listingAgreementRef,
                'review_status' => ReviewStatus::Pending,
                'availability_status' => AvailabilityStatus::Available,
                'owner_authorizes_sale_while_rented' => $data->ownerAuthorizesSaleWhileRented,
                'lease_end_date' => $data->leaseEndDate,
                'current_monthly_rent' => $data->currentMonthlyRent,
                'tenant_vacates_on_sale' => $data->tenantVacatesOnSale,
                'lease_terms_summary' => $data->leaseTermsSummary,
                'internal_notes' => $data->internalNotes,
                'version' => 1,
            ]);
        });

        PropertySubmitted::dispatch((int) $property->getKey(), $property->code, $actor?->getKey());

        return $property;
    }
}
