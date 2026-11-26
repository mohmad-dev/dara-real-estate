<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Owners\Actions\ResolveOwnerPortalTokenAction;
use App\Domains\Owners\Actions\RevokeOwnerPortalTokenAction;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Actions\AuthenticateOwnerPortalAction;
use App\Domains\Properties\Actions\SubmitOwnerChangeRequestAction;
use App\Domains\Properties\Data\AuthenticateOwnerPortalData;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Reports\Queries\OwnerPortalDashboardQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OwnerPortalChangeRequest;
use App\Http\Requests\Api\V1\OwnerPortalLoginRequest;
use App\Support\PublicFormRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OwnerPortalController extends Controller
{
    public function login(
        OwnerPortalLoginRequest $request,
        AuthenticateOwnerPortalAction $action,
    ): JsonResponse {
        if (! PublicFormRateLimiter::attempt('owner_portal_login', $request->ip(), 10, 60)) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();

        try {
            $session = $action->execute(new AuthenticateOwnerPortalData(
                ownerPhone: (string) $validated['owner_phone'],
                referenceCode: (string) $validated['reference_code'],
                deviceName: filled($validated['device_name'] ?? null) ? (string) $validated['device_name'] : null,
            ));
        } catch (InvalidArgumentException) {
            return response()->json([
                'message' => __('owners.portal.invalid_credentials'),
                'errors' => [
                    'reference_code' => [__('owners.portal.invalid_credentials')],
                ],
            ], 422);
        }

        return response()->json([
            'token' => $session->plainToken,
            'expires_at' => $session->expiresAt->toIso8601String(),
            'owner' => [
                'id' => $session->owner->getKey(),
                'name' => $session->owner->name,
                'masked_phone' => $session->owner->maskedPhone(),
            ],
        ]);
    }

    public function dashboard(
        Request $request,
        ResolveOwnerPortalTokenAction $resolver,
        OwnerPortalDashboardQuery $query,
    ): JsonResponse {
        $owner = $resolver->execute($this->extractToken($request));

        if ($owner === null) {
            return response()->json(['message' => __('api.owner_portal_unauthenticated')], 401);
        }

        return response()->json([
            'data' => $query->execute($owner)->toArray(),
        ]);
    }

    public function submitRequest(
        OwnerPortalChangeRequest $request,
        ResolveOwnerPortalTokenAction $resolver,
        SubmitOwnerChangeRequestAction $action,
    ): JsonResponse {
        $owner = $resolver->execute($this->extractToken($request));

        if ($owner === null) {
            return response()->json(['message' => __('api.owner_portal_unauthenticated')], 401);
        }

        $validated = $request->validated();

        try {
            $ownerRequest = $action->execute(new SubmitOwnerChangeRequestData(
                ownerPhone: (string) $owner->phone_encrypted,
                propertyCode: (string) $validated['property_code'],
                requestType: OwnerRequestType::from((string) $validated['request_type']),
                newAskingPrice: filled($validated['new_asking_price'] ?? null)
                    ? number_format((float) $validated['new_asking_price'], 2, '.', '')
                    : null,
                offerType: filled($validated['offer_type'] ?? null)
                    ? OfferType::from((string) $validated['offer_type'])
                    : null,
                notes: filled($validated['notes'] ?? null) ? (string) $validated['notes'] : null,
            ));
        } catch (InvalidArgumentException $e) {
            $message = str_contains($e->getMessage(), 'matching property')
                ? __('api.owner_request_not_matched')
                : __('api.validation_error');

            return response()->json([
                'message' => $message,
                'errors' => [
                    'property_code' => [$message],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.owner_request_created'),
            'data' => [
                'tracking_code' => $ownerRequest->tracking_code,
                'property_code' => is_string($ownerRequest->payload['property_code'] ?? null)
                    ? $ownerRequest->payload['property_code']
                    : strtoupper(trim((string) $validated['property_code'])),
                'status' => $ownerRequest->status->value,
            ],
        ], 201);
    }

    public function logout(
        Request $request,
        RevokeOwnerPortalTokenAction $action,
    ): JsonResponse {
        $action->execute($this->extractToken($request));

        return response()->json([
            'message' => __('api.logged_out'),
        ]);
    }

    private function extractToken(Request $request): ?string
    {
        $headerToken = $request->header('X-Owner-Token');
        if (is_string($headerToken) && trim($headerToken) !== '') {
            return trim($headerToken);
        }

        $bearer = $request->bearerToken();

        return is_string($bearer) && trim($bearer) !== '' ? trim($bearer) : null;
    }
}
