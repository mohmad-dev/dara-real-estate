<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Properties\Actions\MatchListingsAction;
use App\Domains\Properties\Data\MatchedListingData;
use App\Domains\Properties\Data\MatchListingsData;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ListingSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchListingsController extends Controller
{
    public function __invoke(Request $request, MatchListingsAction $action): JsonResponse
    {
        $validated = $request->validate([
            'goal' => ['nullable', 'in:buy,installment,rent'],
            'max_budget' => ['nullable', 'integer', 'min:1000'],
            'location_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);

        $matches = $action->execute(new MatchListingsData(
            goal: isset($validated['goal']) ? (string) $validated['goal'] : 'buy',
            maxBudget: isset($validated['max_budget']) ? (int) $validated['max_budget'] : null,
            locationId: isset($validated['location_id']) ? (int) $validated['location_id'] : null,
            limit: isset($validated['limit']) ? (int) $validated['limit'] : 3,
        ));

        $hasExact = collect($matches)->contains(static fn (MatchedListingData $m): bool => $m->isExact);

        return response()->json([
            'data' => array_map(static fn (MatchedListingData $m): array => [
                'match_percent' => $m->matchPercent,
                'is_exact' => $m->isExact,
                'reasons' => $m->reasons,
                'listing' => (new ListingSummaryResource($m->listing))->resolve($request),
            ], $matches),
            'meta' => [
                'has_exact_match' => $hasExact,
                'whatsapp_url' => MatchListingsAction::buildWhatsappUrl($matches),
            ],
        ]);
    }
}
