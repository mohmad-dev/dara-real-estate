<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin Listing
 */
class ListingSummaryResource extends JsonResource
{
    /**
     * @return array{id: int, thumb: string, card: string, gallery: string}
     */
    public static function formatMedia(Media $media): array
    {
        $originalUrl = $media->getUrl();

        return [
            'id' => (int) $media->getKey(),
            'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $originalUrl,
            'card' => $media->hasGeneratedConversion('card') ? $media->getUrl('card') : $originalUrl,
            'gallery' => $media->hasGeneratedConversion('gallery') ? $media->getUrl('gallery') : $originalUrl,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $property = $this->property;
        $photos = $property->getMedia('public_photos');
        $coverMedia = $photos->first();

        $areaSqm = (string) $property->area_sqm;
        $pricePerSqm = ($this->offer_type === OfferType::Sale && bccomp($areaSqm, '0.00', 2) > 0)
            ? bcdiv((string) $this->asking_price, $areaSqm, 2)
            : null;

        /** @var ?InstallmentPlan $primaryPlan */
        $primaryPlan = $this->offer_type === OfferType::Sale
            ? ($this->activeInstallmentPlans->firstWhere('is_primary', true) ?? $this->activeInstallmentPlans->first())
            : null;

        return [
            'id' => $this->id,
            'offer_type' => $this->offer_type->value,
            'offer_type_label' => $this->offer_type->label(),
            'asking_price' => (string) $this->asking_price,
            'currency' => $this->currency,
            'price_per_sqm' => $pricePerSqm,
            'accepts_cash' => $this->accepts_cash,
            'cash_price' => $this->cash_price !== null ? (string) $this->cash_price : null,
            'accepts_installments' => $this->accepts_installments,
            'rent_period' => $this->rent_period?->value,
            'rent_period_label' => $this->rent_period?->label(),
            'is_negotiable' => $this->is_negotiable,
            'discloses_active_tenancy' => $this->discloses_active_tenancy,
            'published_at' => $this->published_at?->toIso8601String(),
            'property' => [
                'id' => $property->id,
                'code' => $property->code,
                'slug' => $property->slug,
                'title_ar' => $property->title_ar,
                'category' => $property->category->value,
                'category_label' => $property->category->label(),
                'finishing_status' => $property->finishing_status->value,
                'finishing_status_label' => $property->finishing_status->label(),
                'availability_status' => $property->availability_status->value,
                'availability_status_label' => $property->availability_status->label(),
                'is_reserved' => $property->availability_status === AvailabilityStatus::Reserved,
                'can_request_viewing' => $this->canRequestViewing(),
                'area_sqm' => $areaSqm,
                'rooms_count' => $property->rooms_count,
                'bathrooms_count' => $property->bathrooms_count,
                'floor_number' => $property->floor_number,
                'total_floors' => $property->total_floors,
                'last_verified_at' => $property->last_verified_at?->toIso8601String(),
                'latitude' => ($property->latitude ?? $property->location->latitude) !== null
                    ? (float) ($property->latitude ?? $property->location->latitude)
                    : null,
                'longitude' => ($property->longitude ?? $property->location->longitude) !== null
                    ? (float) ($property->longitude ?? $property->location->longitude)
                    : null,
                'location' => LocationResource::make($property->location)->resolve($request),
                'project' => $property->project !== null ? [
                    'id' => $property->project->id,
                    'name_ar' => $property->project->name_ar,
                    'developer_name' => $property->project->developer_name,
                ] : null,
                'cover_image' => $coverMedia instanceof Media ? self::formatMedia($coverMedia) : null,
                'photos_count' => $photos->count(),
            ],
            'primary_installment_plan' => $primaryPlan !== null
                ? InstallmentPlanResource::make($primaryPlan)->resolve($request)
                : null,
        ];
    }

    protected function canRequestViewing(): bool
    {
        $property = $this->property;

        if ($property->review_status !== ReviewStatus::Approved
            || $this->review_status !== ReviewStatus::Approved
            || $this->publication_status !== PublicationStatus::Published
        ) {
            return false;
        }

        if (in_array($property->availability_status, [
            AvailabilityStatus::Reserved,
            AvailabilityStatus::PendingVerification,
            AvailabilityStatus::Sold,
        ], true)) {
            return false;
        }

        if ($property->availability_status === AvailabilityStatus::Rented) {
            return $this->offer_type === OfferType::Sale
                && $property->owner_authorizes_sale_while_rented
                && $this->discloses_active_tenancy;
        }

        return true;
    }
}
