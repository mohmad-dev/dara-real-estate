<?php

namespace App\Domains\Reports\Queries;

use App\Domains\Customers\Models\Inquiry;
use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Reports\Data\OwnerPortalDashboardData;
use App\Domains\Reports\Data\OwnerPortalPropertySummaryData;
use App\Domains\Viewings\Models\Viewing;
use Illuminate\Support\Collection;

final class OwnerPortalDashboardQuery
{
    public function execute(Owner $owner): OwnerPortalDashboardData
    {
        /** @var Collection<int, Property> $properties */
        $properties = Property::query()
            ->where('owner_id', $owner->getKey())
            ->with(['location:id,name_ar', 'listings'])
            ->latest('id')
            ->get();

        $propertyIds = $properties->pluck('id')->all();

        /** @var array<int, int> $viewingsByProperty */
        $viewingsByProperty = $propertyIds === []
            ? []
            : Viewing::query()
                ->whereIn('property_id', $propertyIds)
                ->selectRaw('property_id, count(*) as aggregate')
                ->groupBy('property_id')
                ->pluck('aggregate', 'property_id')
                ->map(static fn (mixed $count): int => (int) $count)
                ->all();

        /** @var array<int, int> $inquiriesByProperty */
        $inquiriesByProperty = $propertyIds === []
            ? []
            : Inquiry::query()
                ->whereIn('property_id', $propertyIds)
                ->selectRaw('property_id, count(*) as aggregate')
                ->groupBy('property_id')
                ->pluck('aggregate', 'property_id')
                ->map(static fn (mixed $count): int => (int) $count)
                ->all();

        $publishedListingsCount = 0;
        $totalViewingsCount = 0;
        $totalInquiriesCount = 0;
        $propertySummaries = [];
        /** @var array<int, string> $propertyCodesById */
        $propertyCodesById = [];

        foreach ($properties as $property) {
            $propertyId = $property->getKey();
            $propertyCodesById[$propertyId] = $property->code;

            $viewingsCount = $viewingsByProperty[$propertyId] ?? 0;
            $inquiriesCount = $inquiriesByProperty[$propertyId] ?? 0;

            $totalViewingsCount += $viewingsCount;
            $totalInquiriesCount += $inquiriesCount;

            $listingsData = [];
            /** @var Listing $listing */
            foreach ($property->listings as $listing) {
                $isPublic = $listing->publication_status === PublicationStatus::Published;
                if ($isPublic) {
                    $publishedListingsCount++;
                }

                $listingsData[] = [
                    'id' => $listing->getKey(),
                    'offer_type' => $listing->offer_type->value,
                    'offer_type_label' => $listing->offer_type->label(),
                    'status' => $listing->publication_status->value,
                    'status_label' => $listing->publication_status->label(),
                    'asking_price' => (string) $listing->asking_price,
                    'rent_period' => $listing->rent_period?->label(),
                    'is_public' => $isPublic,
                ];
            }

            $propertySummaries[] = new OwnerPortalPropertySummaryData(
                propertyId: $propertyId,
                code: $property->code,
                titleAr: $property->title_ar,
                locationNameAr: $property->location->name_ar,
                category: $property->category->value,
                categoryLabel: $property->category->label(),
                reviewStatus: $property->review_status->value,
                reviewStatusLabel: $property->review_status->label(),
                availabilityStatus: $property->availability_status->value,
                availabilityStatusLabel: $property->availability_status->label(),
                areaSqm: (string) $property->area_sqm,
                viewingsCount: $viewingsCount,
                inquiriesCount: $inquiriesCount,
                listings: $listingsData,
            );
        }

        /** @var Collection<int, OwnerRequest> $ownerRequests */
        $ownerRequests = OwnerRequest::query()
            ->where('owner_id', $owner->getKey())
            ->latest('id')
            ->limit(30)
            ->get();

        $pendingRequestsCount = 0;
        $requestsData = [];

        foreach ($ownerRequests as $ownerRequest) {
            if ($ownerRequest->status === OwnerRequestStatus::Pending) {
                $pendingRequestsCount++;
            }

            $requestsData[] = [
                'tracking_code' => $ownerRequest->tracking_code,
                'request_type' => $ownerRequest->request_type->value,
                'request_type_label' => $ownerRequest->request_type->label(),
                'status' => $ownerRequest->status->value,
                'status_label' => $ownerRequest->status->label(),
                'property_code' => $propertyCodesById[$ownerRequest->property_id] ?? null,
                'review_notes' => $ownerRequest->review_notes,
                'created_at' => $ownerRequest->created_at?->toIso8601String() ?? '',
            ];
        }

        return new OwnerPortalDashboardData(
            ownerId: $owner->getKey(),
            ownerName: $owner->name,
            maskedPhone: $owner->maskedPhone(),
            totalProperties: count($propertySummaries),
            publishedListingsCount: $publishedListingsCount,
            totalViewingsCount: $totalViewingsCount,
            totalInquiriesCount: $totalInquiriesCount,
            pendingRequestsCount: $pendingRequestsCount,
            properties: $propertySummaries,
            requests: $requestsData,
        );
    }
}
