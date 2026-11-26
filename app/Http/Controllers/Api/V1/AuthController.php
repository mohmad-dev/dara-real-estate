<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Users\Actions\IssueApiTokenAction;
use App\Domains\Users\Actions\RevokeApiTokenAction;
use App\Domains\Users\Data\IssueApiTokenData;
use App\Domains\Users\Exceptions\AccountSuspendedException;
use App\Domains\Users\Exceptions\InvalidCredentialsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginApiRequest;
use App\Http\Resources\Api\V1\StaffUserResource;
use App\Models\User;
use App\Support\PublicFormRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginApiRequest $request, IssueApiTokenAction $action): JsonResponse
    {
        if (! PublicFormRateLimiter::attempt('api_login', $request->ip(), 10, 60)) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();

        try {
            $issued = $action->execute(new IssueApiTokenData(
                email: (string) $validated['email'],
                password: (string) $validated['password'],
                deviceName: is_string($validated['device_name'] ?? null) && trim($validated['device_name']) !== ''
                    ? $validated['device_name']
                    : 'flutter-mobile',
            ));
        } catch (InvalidCredentialsException) {
            return response()->json([
                'message' => __('api.invalid_credentials'),
                'errors' => [
                    'email' => [__('api.invalid_credentials')],
                ],
            ], 422);
        } catch (AccountSuspendedException) {
            return response()->json([
                'message' => __('api.account_suspended'),
            ], 403);
        }

        return response()->json([
            'token' => $issued->token,
            'token_type' => 'Bearer',
            'user' => StaffUserResource::make($issued->user->loadCount('unreadNotifications'))->resolve($request),
        ]);
    }

    public function logout(Request $request, RevokeApiTokenAction $action): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $action->execute($user);

        return response()->json([
            'message' => __('api.logged_out'),
        ]);
    }

    public function me(Request $request): StaffUserResource
    {
        $user = $request->user();
        assert($user instanceof User);

        return StaffUserResource::make($user->loadCount('unreadNotifications'));
    }
}
