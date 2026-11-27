<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LocationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BootstrapController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $build = static function () use ($request): array {
            $locations = Location::query()
                ->where('is_active', true)
                ->orderBy('name_ar')
                ->get();

            $allPublicListings = Listing::query()
                ->publiclyVisible()
                ->with('property:id,location_id')
                ->get(['id', 'property_id', 'offer_type', 'asking_price']);

            $installmentListingsCount = Listing::query()
                ->publiclyVisible()
                ->withActiveInstallments()
                ->count();

            $installmentPlansCount = InstallmentPlan::query()
                ->where('is_active', true)
                ->whereHas('listing', static fn ($q) => $q->publiclyVisible())
                ->count();

            $districtAssets = [
                'new-beni-suef' => 'images/editorial/prop-newbs-compound.jpg',
                'hay-el-zohour' => 'images/editorial/prop-zohour-apt.jpg',
                'corniche' => 'images/editorial/prop-corniche-furnished.jpg',
                'moqbel' => 'images/editorial/prop-moqbel-shop.jpg',
            ];

            $spotlightLocations = $locations->whereIn('slug', array_keys($districtAssets));
            if ($spotlightLocations->count() < 4) {
                $spotlightLocations = $locations->sortBy('id')->take(4)->values();
            } else {
                $order = array_flip(array_keys($districtAssets));
                $spotlightLocations = $spotlightLocations
                    ->sortBy(static fn (Location $loc): int => $order[$loc->slug] ?? 99)
                    ->values();
            }

            $groupedListings = $allPublicListings->groupBy(
                static fn (Listing $listing): int => (int) $listing->property->location_id,
            );

            $spotlightDistricts = [];
            foreach ($spotlightLocations as $loc) {
                $locListings = $groupedListings->get($loc->getKey(), collect());
                $minPrice = $locListings->min(static fn (Listing $listing): float => (float) $listing->asking_price);

                $spotlightDistricts[] = [
                    'id' => (int) $loc->getKey(),
                    'slug' => $loc->slug,
                    'name_ar' => $loc->name_ar,
                    'count' => $locListings->count(),
                    'min_price' => is_numeric($minPrice) ? number_format((float) $minPrice, 2, '.', '') : null,
                    'image' => asset($districtAssets[$loc->slug] ?? 'images/editorial/prop-newbs-compound.jpg'),
                ];
            }

            $ownerRequestTypes = [
                OwnerRequestType::PriceChange->value => OwnerRequestType::PriceChange->label(),
                OwnerRequestType::ReportSold->value => OwnerRequestType::ReportSold->label(),
                OwnerRequestType::ReportRented->value => OwnerRequestType::ReportRented->label(),
                OwnerRequestType::UpdateDetails->value => OwnerRequestType::UpdateDetails->label(),
                OwnerRequestType::RemoveListing->value => OwnerRequestType::RemoveListing->label(),
            ];

            return [
                'data' => [
                    'stats' => [
                        'published_listings_count' => $allPublicListings->count(),
                        'installment_listings_count' => $installmentListingsCount,
                        'installment_plans_count' => $installmentPlansCount,
                        'districts_count' => $locations->count(),
                    ],
                    'config' => [
                        'whatsapp_number' => (string) config('brokerage.whatsapp_number', '201000000000'),
                        'currency' => 'EGP',
                        'privacy_notice_version' => 'v1',
                    ],
                    'locations' => LocationResource::collection($locations)->resolve($request),
                    'spotlight_districts' => $spotlightDistricts,
                    'options' => [
                        'categories' => PropertyCategory::options(),
                        'finishing_statuses' => FinishingStatus::options(),
                        'offer_types' => OfferType::options(),
                        'rent_periods' => RentPeriod::options(),
                        'owner_types' => OwnerType::options(),
                        'contact_channels' => ContactChannel::options(),
                        'owner_request_types' => $ownerRequestTypes,
                        'customer_statuses' => CustomerStatus::options(),
                        'inquiry_statuses' => InquiryStatus::options(),
                        'interaction_channels' => InteractionChannel::options(),
                        'viewing_statuses' => ViewingStatus::options(),
                    ],
                ],
            ];
        };

        $payload = app()->runningUnitTests()
            ? $build()
            : Cache::remember('api:v1:bootstrap:v1', 60, $build);

        return response()
            ->json($payload)
            ->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=120');
    }
}
