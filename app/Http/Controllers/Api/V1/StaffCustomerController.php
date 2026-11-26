<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Actions\LogCustomerInteractionAction;
use App\Domains\Customers\Actions\RevealCustomerPhoneAction;
use App\Domains\Customers\Data\LogCustomerInteractionData;
use App\Domains\Customers\Data\RevealCustomerPhoneData;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Exceptions\PhoneRevealRateLimitExceededException;
use App\Domains\Customers\Models\Customer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LogInteractionApiRequest;
use App\Http\Requests\Api\V1\RevealCustomerPhoneApiRequest;
use App\Http\Resources\Api\V1\StaffCustomerResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class StaffCustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        assert($actor instanceof User);

        Gate::forUser($actor)->authorize('viewAny', Customer::class);

        $query = Customer::query()
            ->visibleTo($actor)
            ->with('assignedAgent:id,name');

        $status = $request->query('status');
        if (is_string($status) && CustomerStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $q = $request->query('q');
        if (is_string($q) && trim($q) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q));
            $query->where('name', 'ilike', "%{$escaped}%");
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        return StaffCustomerResource::collection($query->latest('id')->paginate($perPage));
    }

    public function show(Request $request, Customer $customer): StaffCustomerResource
    {
        $actor = $request->user();
        assert($actor instanceof User);

        Gate::forUser($actor)->authorize('view', $customer);

        return StaffCustomerResource::make($customer->loadMissing('assignedAgent:id,name'));
    }

    public function revealPhone(
        RevealCustomerPhoneApiRequest $request,
        Customer $customer,
        RevealCustomerPhoneAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();

        try {
            $phone = $action->execute(
                $customer,
                new RevealCustomerPhoneData(
                    reason: (string) $validated['reason'],
                    ipAddress: $request->ip(),
                ),
                $actor,
            );
        } catch (PhoneRevealRateLimitExceededException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 429);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'reason' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'data' => [
                'customer_id' => $customer->id,
                'phone' => $phone,
            ],
        ]);
    }

    public function logInteraction(
        LogInteractionApiRequest $request,
        Customer $customer,
        LogCustomerInteractionAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();
        $nextFollowUpAt = filled($validated['next_follow_up_at'] ?? null)
            ? CarbonImmutable::parse((string) $validated['next_follow_up_at'])
            : null;

        $interaction = $action->execute(
            new LogCustomerInteractionData(
                customerId: $customer->id,
                channel: InteractionChannel::from((string) $validated['channel']),
                summary: (string) $validated['summary'],
                nextFollowUpAt: $nextFollowUpAt,
            ),
            $actor,
        );

        return response()->json([
            'message' => __('api.interaction_logged'),
            'data' => [
                'id' => $interaction->id,
                'customer_id' => $interaction->customer_id,
                'channel' => $interaction->channel->value,
                'channel_label' => $interaction->channel->label(),
                'summary' => $interaction->summary,
                'next_follow_up_at' => $interaction->next_follow_up_at?->toIso8601String(),
                'created_at' => $interaction->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
