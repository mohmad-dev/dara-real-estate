<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Actions\SubmitOwnerChangeRequestAction;
use App\Domains\Properties\Actions\SubmitPublicOwnerPropertyAction;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Data\SubmitPublicOwnerPropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Models\Property;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SubmitOwnerChangeRequestApiRequest;
use App\Http\Requests\Api\V1\SubmitOwnerPropertyApiRequest;
use App\Support\PublicFormRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PublicOwnerController extends Controller
{
    public function submitProperty(
        SubmitOwnerPropertyApiRequest $request,
        SubmitPublicOwnerPropertyAction $action,
    ): JsonResponse {
        if (! PublicFormRateLimiter::attempt(
            'api_owner_submit',
            $request->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            600,
        )) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();
        $offerTypeEnum = OfferType::from((string) $validated['offer_type']);

        $rawPhotos = $request->file('photos', []);
        $photos = is_array($rawPhotos)
            ? array_values($rawPhotos)
            : [$rawPhotos];

        try {
            $ownerRequest = $action->execute(new SubmitPublicOwnerPropertyData(
                ownerName: (string) $validated['owner_name'],
                ownerPhone: (string) $validated['owner_phone'],
                locationId: (int) $validated['location_id'],
                category: PropertyCategory::from((string) $validated['category']),
                areaSqm: number_format((float) $validated['area_sqm'], 2, '.', ''),
                finishingStatus: FinishingStatus::from((string) $validated['finishing_status']),
                titleAr: (string) $validated['title_ar'],
                offerType: $offerTypeEnum,
                askingPrice: number_format((float) $validated['asking_price'], 2, '.', ''),
                ownerType: OwnerType::from((string) $validated['owner_type']),
                ownerSecondaryPhone: filled($validated['owner_secondary_phone'] ?? null) ? (string) $validated['owner_secondary_phone'] : null,
                descriptionAr: filled($validated['description_ar'] ?? null) ? (string) $validated['description_ar'] : null,
                addressDetailsAr: filled($validated['address_details_ar'] ?? null) ? (string) $validated['address_details_ar'] : null,
                roomsCount: isset($validated['rooms_count']) ? (int) $validated['rooms_count'] : null,
                bathroomsCount: isset($validated['bathrooms_count']) ? (int) $validated['bathrooms_count'] : null,
                floorNumber: isset($validated['floor_number']) ? (int) $validated['floor_number'] : null,
                totalFloors: isset($validated['total_floors']) ? (int) $validated['total_floors'] : null,
                rentPeriod: $offerTypeEnum === OfferType::Rent
                    ? RentPeriod::from((string) ($validated['rent_period'] ?: RentPeriod::Monthly->value))
                    : null,
                acceptsCash: $offerTypeEnum === OfferType::Sale ? (bool) ($validated['accepts_cash'] ?? true) : true,
                cashPrice: ($offerTypeEnum === OfferType::Sale && filled($validated['cash_price'] ?? null))
                    ? number_format((float) $validated['cash_price'], 2, '.', '')
                    : null,
                acceptsInstallments: $offerTypeEnum === OfferType::Sale && (bool) ($validated['accepts_installments'] ?? false),
                isNegotiable: (bool) ($validated['is_negotiable'] ?? false),
                ownerConsentGranted: true,
                marketingConsentGranted: (bool) ($validated['marketing_consent_granted'] ?? false),
                sourceIp: $request->ip(),
                photos: $photos,
            ));
        } catch (InvalidArgumentException $e) {
            $field = str_contains($e->getMessage(), 'phone') ? 'owner_phone' : 'asking_price';
            $message = $field === 'owner_phone'
                ? __('api.invalid_phone')
                : __('api.validation_error');

            return response()->json([
                'message' => $message,
                'errors' => [
                    $field => [$message],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.owner_submission_created'),
            'data' => [
                'tracking_code' => $ownerRequest->tracking_code,
                'property_code' => is_string($ownerRequest->payload['property_code'] ?? null)
                    ? $ownerRequest->payload['property_code']
                    : null,
                'status' => $ownerRequest->status->value,
            ],
        ], 201);
    }

    public function submitChangeRequest(
        SubmitOwnerChangeRequestApiRequest $request,
        SubmitOwnerChangeRequestAction $action,
    ): JsonResponse {
        if (! PublicFormRateLimiter::attempt(
            'api_owner_change_request',
            $request->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            600,
        )) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();

        try {
            $ownerRequest = $action->execute(new SubmitOwnerChangeRequestData(
                ownerPhone: (string) $validated['owner_phone'],
                propertyCode: (string) $validated['property_code'],
                requestType: OwnerRequestType::from((string) $validated['request_type']),
                newAskingPrice: filled($validated['new_asking_price'] ?? null)
                    ? number_format((float) $validated['new_asking_price'], 2, '.', '')
                    : null,
                offerType: filled($validated['offer_type'] ?? null)
                    ? OfferType::from((string) $validated['offer_type'])
                    : null,
                newTitleAr: filled($validated['new_title_ar'] ?? null) ? (string) $validated['new_title_ar'] : null,
                newDescriptionAr: filled($validated['new_description_ar'] ?? null) ? (string) $validated['new_description_ar'] : null,
                notes: filled($validated['notes'] ?? null) ? (string) $validated['notes'] : null,
            ));
        } catch (InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'matching property')) {
                $field = 'property_code';
                $message = __('api.owner_request_not_matched');
            } elseif (str_contains($e->getMessage(), 'phone')) {
                $field = 'owner_phone';
                $message = __('api.invalid_phone');
            } else {
                $field = 'request_type';
                $message = __('api.validation_error');
            }

            return response()->json([
                'message' => $message,
                'errors' => [
                    $field => [$message],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.owner_request_created'),
            'data' => [
                'tracking_code' => $ownerRequest->tracking_code,
                'status' => $ownerRequest->status->value,
            ],
        ], 201);
    }

    public function track(Request $request, string $trackingCode): JsonResponse
    {
        if (! PublicFormRateLimiter::attempt('api_owner_track', $request->ip(), 15, 60)) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $code = trim(strtoupper($trackingCode));

        /** @var ?OwnerRequest $ownerRequest */
        $ownerRequest = OwnerRequest::query()
            ->where('tracking_code', $code)
            ->first();

        if ($ownerRequest === null) {
            return response()->json(['message' => __('api.owner_request_not_found')], 404);
        }

        $propertyCode = Property::query()->whereKey($ownerRequest->property_id)->value('code');

        return response()->json([
            'data' => [
                'tracking_code' => $ownerRequest->tracking_code,
                'status' => $ownerRequest->status->value,
                'status_label' => $ownerRequest->status->label(),
                'request_type' => $ownerRequest->request_type->value,
                'request_type_label' => $ownerRequest->request_type->label(),
                'property_code' => is_string($propertyCode) ? $propertyCode : null,
                'submitted_at' => $ownerRequest->created_at?->toIso8601String(),
                'reviewed_at' => $ownerRequest->reviewed_at?->toIso8601String(),
                'review_notes' => $ownerRequest->review_notes,
            ],
        ]);
    }
}
