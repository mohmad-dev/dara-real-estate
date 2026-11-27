<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class MapListingsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $build = static function (): array {
            $listings = Listing::query()
                ->publiclyVisible()
                ->with([
                    'property.location.parent',
                    'property.media',
                ])
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(150)
                ->get();

            $properties = [];
            $districtCounts = [];
            $usedCoords = [];

            foreach ($listings as $listing) {
                $property = $listing->property;
                $location = $property->location;
                $locId = (int) $location->getKey();
                $districtCounts[$locId] = ($districtCounts[$locId] ?? 0) + 1;

                $lat = $property->latitude !== null
                    ? (float) $property->latitude
                    : ($location->latitude !== null ? (float) $location->latitude : 29.0661);
                $lng = $property->longitude !== null
                    ? (float) $property->longitude
                    : ($location->longitude !== null ? (float) $location->longitude : 31.0994);

                // Avoid stacking multiple pins from the same district at exact identical coordinates
                $coordKey = sprintf('%.5f,%.5f', $lat, $lng);
                $collisionCount = $usedCoords[$coordKey] ?? 0;
                if ($collisionCount > 0 && $property->latitude === null) {
                    $angle = $collisionCount * 1.1;
                    $radius = 0.0018 * (1 + (int) ($collisionCount / 4));
                    $lat += sin($angle) * $radius;
                    $lng += cos($angle) * $radius;
                }
                $usedCoords[$coordKey] = $collisionCount + 1;

                $price = (float) $listing->asking_price;
                if ($price >= 1_000_000) {
                    $priceShort = rtrim(rtrim(number_format($price / 1_000_000, 2, '.', ''), '0'), '.').'M';
                } elseif ($price >= 1_000) {
                    $priceShort = rtrim(rtrim(number_format($price / 1_000, 1, '.', ''), '0'), '.').'K';
                } else {
                    $priceShort = number_format($price, 0, '.', '');
                }

                $cover = $property->getFirstMedia('public_photos');
                $coverUrl = $cover !== null
                    ? ($cover->hasGeneratedConversion('card') ? $cover->getUrl('card') : $cover->getUrl())
                    : null;

                $properties[] = [
                    'id' => (int) $property->getKey(),
                    'listing_id' => (int) $listing->getKey(),
                    'code' => $property->code,
                    'slug' => $property->slug,
                    'title_ar' => $property->title_ar,
                    'offer_type' => $listing->offer_type->value,
                    'offer_type_label' => $listing->offer_type->label(),
                    'asking_price' => (string) $listing->asking_price,
                    'price_short' => $priceShort,
                    'accepts_installments' => (bool) $listing->accepts_installments,
                    'area_sqm' => (string) $property->area_sqm,
                    'rooms_count' => $property->rooms_count,
                    'location_id' => $locId,
                    'location_slug' => $location->slug,
                    'location_name_ar' => $location->name_ar,
                    'parent_location_slug' => $location->parent?->slug,
                    'latitude' => round($lat, 6),
                    'longitude' => round($lng, 6),
                    'cover_image' => $coverUrl,
                    'is_reserved' => $property->availability_status === AvailabilityStatus::Reserved,
                    'url' => route('public.listing.show', [
                        'offerType' => $listing->offer_type->value,
                        'code' => $property->code,
                        'slug' => $property->slug,
                    ], false),
                ];
            }

            $locations = Location::query()
                ->where('is_active', true)
                ->with('parent:id,slug,name_ar')
                ->orderBy('id')
                ->get();

            $districts = [];
            foreach ($locations as $loc) {
                $districts[] = [
                    'id' => (int) $loc->getKey(),
                    'slug' => $loc->slug,
                    'parent_slug' => $loc->parent?->slug,
                    'name_ar' => $loc->name_ar,
                    'type' => $loc->type->value,
                    'latitude' => $loc->latitude !== null ? (float) $loc->latitude : 29.0661,
                    'longitude' => $loc->longitude !== null ? (float) $loc->longitude : 31.0994,
                    'map_zoom' => $loc->map_zoom !== null ? (float) $loc->map_zoom : 13.5,
                    'count' => $districtCounts[(int) $loc->getKey()] ?? 0,
                ];
            }

            return [
                'data' => [
                    'properties' => $properties,
                    'districts' => $districts,
                ],
            ];
        };

        $payload = app()->runningUnitTests()
            ? $build()
            : Cache::remember('api:v1:map:properties:v1', 30, $build);

        return response()
            ->json($payload)
            ->header('Cache-Control', 'public, max-age=30, stale-while-revalidate=60');
    }
}
