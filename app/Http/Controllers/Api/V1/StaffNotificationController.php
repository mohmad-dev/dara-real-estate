<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Notifications\Actions\MarkNotificationReadAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StaffNotificationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffNotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        assert($actor instanceof User);

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        return StaffNotificationResource::collection(
            $actor->notifications()->latest()->paginate($perPage),
        );
    }

    public function markRead(
        Request $request,
        string $notificationId,
        MarkNotificationReadAction $action,
    ): JsonResponse {
        $actor = $request->user();
        assert($actor instanceof User);

        $notification = $action->execute($notificationId, $actor);

        return response()->json([
            'message' => __('api.notification_marked_read'),
            'data' => StaffNotificationResource::make($notification)->resolve($request),
        ]);
    }
}
