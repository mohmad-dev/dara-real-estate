<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Notifications\Actions\RegisterDeviceTokenAction;
use App\Domains\Notifications\Data\RegisterDeviceTokenData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegisterDeviceTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StaffDeviceTokenController extends Controller
{
    public function store(
        RegisterDeviceTokenRequest $request,
        RegisterDeviceTokenAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $record = $action->execute(new RegisterDeviceTokenData(
            platform: (string) $validated['platform'],
            token: (string) $validated['token'],
            deviceName: filled($validated['device_name'] ?? null) ? (string) $validated['device_name'] : null,
        ), $actor);

        return response()->json([
            'message' => __('api.device_token_registered'),
            'data' => [
                'id' => $record->getKey(),
                'platform' => $record->platform,
                'device_name' => $record->device_name,
                'last_seen_at' => $record->last_seen_at->toIso8601String(),
            ],
        ], 201);
    }
}
