<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin Listing
 */
class ListingDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $property = $this->property;
        $isRentedDisclosed = $property->availability_status === AvailabilityStatus::Rented
            && $this->discloses_active_tenancy;

        $summary = ListingSummaryResource::make($this->resource)->resolve($request);
        $gallery = $property->getMedia('public_photos')
            ->map(static fn (Media $media): array => ListingSummaryResource::formatMedia($media))
            ->values()
            ->all();

        $installmentPlans = $this->offer_type === OfferType::Sale
            ? InstallmentPlanResource::collection($this->activeInstallmentPlans)->resolve($request)
            : [];

        return array_merge($summary, [
            'description_ar' => $property->description_ar,
            'address_details_ar' => $property->address_details_ar,
            'features' => $property->features,
            'tenancy_disclosure_summary' => $isRentedDisclosed ? $this->tenancy_disclosure_summary : null,
            'lease_end_date' => $isRentedDisclosed ? $property->lease_end_date?->toDateString() : null,
            'tenant_vacates_on_sale' => $isRentedDisclosed ? $property->tenant_vacates_on_sale : null,
            'gallery' => $gallery,
            'installment_plans' => $installmentPlans,
        ]);
    }
}
