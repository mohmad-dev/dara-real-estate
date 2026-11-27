<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Viewings\Actions\RequestViewingAction;
use App\Domains\Viewings\Data\RequestViewingData;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RequestViewingApiRequest;
use App\Http\Resources\Api\V1\ListingDetailResource;
use App\Http\Resources\Api\V1\ListingSummaryResource;
use App\Support\PublicFormRateLimiter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

class PublicListingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Listing::query()
            ->publiclyVisible()
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans']);

        $section = $request->query('section');
        $offerTypeParam = $request->query('offer_type');

        if ($section === 'installment') {
            $query->withActiveInstallments();
        } elseif ($section === 'rent') {
            $query->where('offer_type', OfferType::Rent->value);
        } elseif ($section === 'sale') {
            $query->where('offer_type', OfferType::Sale->value);
        } elseif (is_string($offerTypeParam) && OfferType::tryFrom($offerTypeParam) !== null) {
            $query->where('offer_type', $offerTypeParam);
        }

        if (filter_var($request->query('installments_only', false), FILTER_VALIDATE_BOOLEAN)) {
            $query->withActiveInstallments();
        }

        $q = $request->query('q');
        if (is_string($q) && trim($q) !== '') {
            $query->searchArabic($q);
        }

        $locationId = $request->query('location_id');
        if (is_numeric($locationId)) {
            $locId = (int) $locationId;
            $query->whereHas('property', static fn (Builder $p) => $p->where('location_id', $locId));
        }

        $category = $request->query('category');
        if (is_string($category) && PropertyCategory::tryFrom($category) !== null) {
            $query->whereHas('property', static fn (Builder $p) => $p->where('category', $category));
        }

        $finishing = $request->query('finishing_status');
        if (is_string($finishing) && FinishingStatus::tryFrom($finishing) !== null) {
            $query->whereHas('property', static fn (Builder $p) => $p->where('finishing_status', $finishing));
        }

        $minPrice = $request->query('min_price');
        if (is_numeric($minPrice)) {
            $query->where('asking_price', '>=', number_format((float) $minPrice, 2, '.', ''));
        }

        $maxPrice = $request->query('max_price');
        if (is_numeric($maxPrice)) {
            $query->where('asking_price', '<=', number_format((float) $maxPrice, 2, '.', ''));
        }

        $minArea = $request->query('min_area');
        if (is_numeric($minArea)) {
            $minAreaStr = number_format((float) $minArea, 2, '.', '');
            $query->whereHas('property', static fn (Builder $p) => $p->where('area_sqm', '>=', $minAreaStr));
        }

        $maxArea = $request->query('max_area');
        if (is_numeric($maxArea)) {
            $maxAreaStr = number_format((float) $maxArea, 2, '.', '');
            $query->whereHas('property', static fn (Builder $p) => $p->where('area_sqm', '<=', $maxAreaStr));
        }

        $codesParam = $request->query('codes');
        if (is_string($codesParam) && trim($codesParam) !== '') {
            $codes = array_values(array_unique(array_filter(array_map(
                static fn (string $code): string => trim(strtoupper($code)),
                explode(',', $codesParam),
            ), static fn (string $code): bool => $code !== '')));

            if ($codes !== []) {
                $query->whereHas('property', static fn (Builder $p) => $p->whereIn('code', $codes));
            }
        }

        match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderBy('asking_price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('asking_price')->orderByDesc('id'),
            'area_desc' => $query->orderByDesc(
                Property::query()->select('area_sqm')->whereColumn('properties.id', 'listings.property_id'),
            )->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = min(30, max(1, (int) $request->query('per_page', 12)));

        return ListingSummaryResource::collection($query->paginate($perPage));
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $normalizedCode = trim(strtoupper($code));
        $offerTypeParam = $request->query('offer_type');

        $query = Listing::query()
            ->publiclyVisible()
            ->whereHas('property', static fn (Builder $p) => $p->where('code', $normalizedCode))
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans']);

        if (is_string($offerTypeParam) && OfferType::tryFrom($offerTypeParam) !== null) {
            $query->where('offer_type', $offerTypeParam);
        } else {
            $query->orderBy('id');
        }

        $listing = $query->first();
        if ($listing === null) {
            return response()->json([
                'message' => __('public.errors.listing_not_found'),
            ], 404);
        }
        $property = $listing->property;

        $similarBaseQuery = Listing::query()
            ->publiclyVisible()
            ->whereKeyNot($listing->id)
            ->where('offer_type', $listing->offer_type->value)
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans'])
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $preferredSimilar = (clone $similarBaseQuery)
            ->whereHas('property', static function (Builder $p) use ($property): void {
                $p->where('location_id', $property->location_id)
                    ->orWhere('category', $property->category->value);
            })
            ->limit(4)
            ->get();

        $similarListings = $preferredSimilar;
        if ($similarListings->count() < 4) {
            $fallbackSimilar = (clone $similarBaseQuery)
                ->whereNotIn('id', $similarListings->pluck('id')->all())
                ->limit(4 - $similarListings->count())
                ->get();

            $similarListings = $similarListings->concat($fallbackSimilar);
        }

        return response()->json([
            'data' => ListingDetailResource::make($listing)->resolve($request),
            'similar_listings' => ListingSummaryResource::collection($similarListings)->resolve($request),
        ]);
    }

    public function requestViewing(
        RequestViewingApiRequest $request,
        string $code,
        RequestViewingAction $action,
    ): JsonResponse {
        if (! PublicFormRateLimiter::attempt(
            'api_viewing_request',
            $request->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            60,
        )) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();
        $normalizedCode = trim(strtoupper($code));
        $offerType = is_string($validated['offer_type'] ?? null) ? $validated['offer_type'] : null;

        $query = Listing::query()
            ->publiclyVisible()
            ->whereHas('property', static fn (Builder $p) => $p->where('code', $normalizedCode))
            ->with('property');

        if ($offerType !== null) {
            $query->where('offer_type', $offerType);
        } else {
            $query->orderBy('id');
        }

        $listing = $query->first();
        if ($listing === null) {
            return response()->json([
                'message' => __('public.errors.listing_not_found'),
            ], 404);
        }

        $channelValue = is_string($validated['preferred_contact_channel'] ?? null)
            ? $validated['preferred_contact_channel']
            : ContactChannel::Phone->value;

        try {
            $inquiry = $action->execute(new RequestViewingData(
                propertyId: $listing->property_id,
                customerName: (string) $validated['customer_name'],
                customerPhone: (string) $validated['customer_phone'],
                listingId: $listing->id,
                preferredDate: filled($validated['preferred_date'] ?? null) ? (string) $validated['preferred_date'] : null,
                message: filled($validated['message'] ?? null) ? (string) $validated['message'] : null,
                preferredContactChannel: ContactChannel::from($channelValue),
                contactConsentGranted: true,
                marketingConsentGranted: (bool) ($validated['marketing_consent_granted'] ?? false),
                privacyNoticeVersion: is_string($validated['privacy_notice_version'] ?? null)
                    ? $validated['privacy_notice_version']
                    : 'v1',
                sourceIp: $request->ip(),
            ));
        } catch (ViewingBlockedByAvailabilityException) {
            return response()->json([
                'message' => __('api.viewing_blocked'),
                'errors' => [
                    'code' => [__('api.viewing_blocked')],
                ],
            ], 422);
        } catch (InvalidArgumentException) {
            return response()->json([
                'message' => __('api.invalid_phone'),
                'errors' => [
                    'customer_phone' => [__('api.invalid_phone')],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.viewing_requested'),
            'data' => [
                'inquiry_id' => $inquiry->id,
                'status' => $inquiry->status->value,
            ],
        ], 201);
    }
}
