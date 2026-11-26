<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Viewings\Actions\RescheduleViewingAction;
use App\Domains\Viewings\Actions\ScheduleViewingAction;
use App\Domains\Viewings\Actions\UpdateViewingStatusAction;
use App\Domains\Viewings\Data\RescheduleViewingData;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Domains\Viewings\Data\UpdateViewingStatusData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use App\Domains\Viewings\Models\Viewing;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RescheduleViewingApiRequest;
use App\Http\Requests\Api\V1\ScheduleViewingApiRequest;
use App\Http\Requests\Api\V1\UpdateViewingStatusApiRequest;
use App\Http\Resources\Api\V1\StaffViewingResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class StaffViewingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        assert($actor instanceof User);

        Gate::forUser($actor)->authorize('viewAny', Viewing::class);

        $query = Viewing::query()
            ->visibleTo($actor)
            ->with([
                'property.location',
                'listing:id,offer_type,asking_price',
                'customer:id,name,phone_encrypted',
                'agent:id,name',
            ]);

        $status = $request->query('status');
        if (is_string($status) && ViewingStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $upcoming = filter_var($request->query('upcoming', false), FILTER_VALIDATE_BOOLEAN);
        if ($upcoming) {
            $query->where('scheduled_at', '>=', now())->orderBy('scheduled_at');
        } else {
            $query->orderByDesc('scheduled_at');
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        return StaffViewingResource::collection($query->paginate($perPage));
    }

    public function store(ScheduleViewingApiRequest $request, ScheduleViewingAction $action): JsonResponse
    {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();

        try {
            $viewing = $action->execute(
                new ScheduleViewingData(
                    propertyId: (int) $validated['property_id'],
                    customerId: (int) $validated['customer_id'],
                    scheduledAt: CarbonImmutable::parse((string) $validated['scheduled_at']),
                    listingId: isset($validated['listing_id']) ? (int) $validated['listing_id'] : null,
                    inquiryId: isset($validated['inquiry_id']) ? (int) $validated['inquiry_id'] : null,
                    agentId: isset($validated['agent_id']) ? (int) $validated['agent_id'] : null,
                    agentNotes: filled($validated['agent_notes'] ?? null) ? (string) $validated['agent_notes'] : null,
                ),
                $actor,
            );
        } catch (ViewingBlockedByAvailabilityException|InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'property_id' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.viewing_scheduled'),
            'data' => StaffViewingResource::make($viewing->loadMissing([
                'property.location',
                'listing:id,offer_type,asking_price',
                'customer:id,name,phone_encrypted',
                'agent:id,name',
            ]))->resolve($request),
        ], 201);
    }

    public function updateStatus(
        UpdateViewingStatusApiRequest $request,
        Viewing $viewing,
        UpdateViewingStatusAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();

        try {
            $updated = $action->execute(
                $viewing,
                new UpdateViewingStatusData(
                    status: ViewingStatus::from((string) $validated['status']),
                    customerFeedback: filled($validated['customer_feedback'] ?? null) ? (string) $validated['customer_feedback'] : null,
                    agentNotes: filled($validated['agent_notes'] ?? null) ? (string) $validated['agent_notes'] : null,
                ),
                $actor,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'status' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.viewing_updated'),
            'data' => StaffViewingResource::make($updated->loadMissing([
                'property.location',
                'listing:id,offer_type,asking_price',
                'customer:id,name,phone_encrypted',
                'agent:id,name',
            ]))->resolve($request),
        ]);
    }

    public function reschedule(
        RescheduleViewingApiRequest $request,
        Viewing $viewing,
        RescheduleViewingAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();

        try {
            $updated = $action->execute(
                $viewing,
                new RescheduleViewingData(
                    newScheduledAt: CarbonImmutable::parse((string) $validated['scheduled_at']),
                    agentNotes: filled($validated['agent_notes'] ?? null) ? (string) $validated['agent_notes'] : null,
                ),
                $actor,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'scheduled_at' => [$e->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.viewing_rescheduled'),
            'data' => StaffViewingResource::make($updated->loadMissing([
                'property.location',
                'listing:id,offer_type,asking_price',
                'customer:id,name,phone_encrypted',
                'agent:id,name',
            ]))->resolve($request),
        ]);
    }
}
