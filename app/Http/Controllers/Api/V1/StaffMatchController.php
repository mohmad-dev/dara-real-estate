<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Queries\FindMatchingListingsForAgentQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StaffMatchResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffMatchController extends Controller
{
    public function __invoke(
        Request $request,
        FindMatchingListingsForAgentQuery $query,
    ): AnonymousResourceCollection {
        $actor = $request->user();
        assert($actor instanceof User);

        $limit = min(50, max(1, (int) $request->query('limit', 30)));
        $matches = $query->execute($actor, $limit);

        return StaffMatchResource::collection($matches);
    }
}
