<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\UpdatePropertyData;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use App\Support\ArabicNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdatePropertyAction
{
    public function execute(Property $property, UpdatePropertyData $data, User $actor): Property
    {
        Gate::forUser($actor)->authorize('update', $property);

        return DB::transaction(function () use ($property, $data): Property {
            /** @var Property $locked */
            $locked = Property::query()->whereKey($property->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->version !== $data->expectedVersion) {
                throw new StaleVersionException('property');
            }

            $location = Location::query()->findOrFail($data->locationId);
            $slug = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $data->titleAr), '-');
            if ($slug === '') {
                $slug = 'property';
            }

            $addressNormalized = ArabicNormalizer::normalize(trim($location->name_ar.' '.($data->addressDetailsAr ?? '')));
            $searchTextNormalized = ArabicNormalizer::normalize(implode(' ', array_filter([
                $locked->code,
                $data->titleAr,
                $location->name_ar,
                $data->addressDetailsAr,
                $data->category->label(),
                $data->descriptionAr,
            ])));

            // Deliberately preserve last_verified_at and verification_due_at on regular edits.
            $locked->forceFill([
                'slug' => $slug,
                'source_type' => $data->sourceType,
                'owner_id' => $data->ownerId,
                'external_broker_id' => $data->externalBrokerId,
                'project_id' => $data->projectId,
                'assigned_agent_id' => $data->assignedAgentId,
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
                'owner_authorizes_sale_while_rented' => $data->ownerAuthorizesSaleWhileRented,
                'lease_end_date' => $data->leaseEndDate,
                'current_monthly_rent' => $data->currentMonthlyRent,
                'tenant_vacates_on_sale' => $data->tenantVacatesOnSale,
                'lease_terms_summary' => $data->leaseTermsSummary,
                'internal_notes' => $data->internalNotes,
                'version' => $locked->version + 1,
            ])->save();

            return $locked->refresh();
        });
    }
}
