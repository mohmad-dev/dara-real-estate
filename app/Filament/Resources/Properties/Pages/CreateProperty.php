<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreatePropertyAction::class)->execute(
            new CreatePropertyData(
                sourceType: PropertySourceType::from((string) $data['source_type']),
                locationId: (int) $data['location_id'],
                category: PropertyCategory::from((string) $data['category']),
                areaSqm: (string) $data['area_sqm'],
                finishingStatus: FinishingStatus::from((string) $data['finishing_status']),
                titleAr: (string) $data['title_ar'],
                descriptionAr: isset($data['description_ar']) ? (string) $data['description_ar'] : null,
                addressDetailsAr: isset($data['address_details_ar']) ? (string) $data['address_details_ar'] : null,
                roomsCount: isset($data['rooms_count']) ? (int) $data['rooms_count'] : null,
                bathroomsCount: isset($data['bathrooms_count']) ? (int) $data['bathrooms_count'] : null,
                floorNumber: isset($data['floor_number']) ? (int) $data['floor_number'] : null,
                totalFloors: isset($data['total_floors']) ? (int) $data['total_floors'] : null,
                ownerId: isset($data['owner_id']) ? (int) $data['owner_id'] : null,
                externalBrokerId: isset($data['external_broker_id']) ? (int) $data['external_broker_id'] : null,
                projectId: isset($data['project_id']) ? (int) $data['project_id'] : null,
                assignedAgentId: isset($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
                listingAgreementRef: isset($data['listing_agreement_ref']) ? (string) $data['listing_agreement_ref'] : null,
                internalNotes: isset($data['internal_notes']) ? (string) $data['internal_notes'] : null,
                ownerAuthorizesSaleWhileRented: (bool) ($data['owner_authorizes_sale_while_rented'] ?? false),
                leaseEndDate: isset($data['lease_end_date']) ? (string) $data['lease_end_date'] : null,
                currentMonthlyRent: isset($data['current_monthly_rent']) ? (string) $data['current_monthly_rent'] : null,
                tenantVacatesOnSale: isset($data['tenant_vacates_on_sale']) ? (bool) $data['tenant_vacates_on_sale'] : null,
                leaseTermsSummary: isset($data['lease_terms_summary']) ? (string) $data['lease_terms_summary'] : null,
                latitude: isset($data['latitude']) && $data['latitude'] !== '' ? (string) $data['latitude'] : null,
                longitude: isset($data['longitude']) && $data['longitude'] !== '' ? (string) $data['longitude'] : null,
            ),
            $actor,
        );
    }
}
