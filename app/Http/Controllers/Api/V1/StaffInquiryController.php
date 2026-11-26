<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Actions\UpdateInquiryStatusAction;
use App\Domains\Customers\Data\UpdateInquiryStatusData;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\Inquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateInquiryStatusApiRequest;
use App\Http\Resources\Api\V1\StaffInquiryResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class StaffInquiryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        assert($actor instanceof User);

        Gate::forUser($actor)->authorize('viewAny', Inquiry::class);

        $query = Inquiry::query()
            ->visibleTo($actor)
            ->with([
                'customer:id,name,phone_encrypted',
                'property:id,code,title_ar',
                'listing:id,offer_type,asking_price',
                'assignedAgent:id,name',
            ]);

        $status = $request->query('status');
        if (is_string($status) && InquiryStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $inquiryType = $request->query('inquiry_type');
        if (is_string($inquiryType) && InquiryType::tryFrom($inquiryType) !== null) {
            $query->where('inquiry_type', $inquiryType);
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        return StaffInquiryResource::collection($query->latest('id')->paginate($perPage));
    }

    public function updateStatus(
        UpdateInquiryStatusApiRequest $request,
        Inquiry $inquiry,
        UpdateInquiryStatusAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $validated = $request->validated();

        try {
            $updated = $action->execute(
                $inquiry,
                new UpdateInquiryStatusData(
                    status: InquiryStatus::from((string) $validated['status']),
                    assignedAgentId: isset($validated['assigned_agent_id']) ? (int) $validated['assigned_agent_id'] : null,
                    closedReason: filled($validated['closed_reason'] ?? null) ? (string) $validated['closed_reason'] : null,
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
            'message' => __('api.inquiry_updated'),
            'data' => StaffInquiryResource::make($updated->loadMissing([
                'customer:id,name,phone_encrypted',
                'property:id,code,title_ar',
                'listing:id,offer_type,asking_price',
                'assignedAgent:id,name',
            ]))->resolve($request),
        ]);
    }
}
