<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Customers\Data\AgentMatchItemData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AgentMatchItemData
 */
class StaffMatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var AgentMatchItemData $item */
        $item = $this->resource;
        $match = $item->match;

        return [
            'score' => $match->score,
            'matched_criteria' => $match->matchedCriteria,
            'customer' => [
                'id' => $match->customerId,
                'name' => $match->customerName,
                'masked_phone' => $match->customerMaskedPhone,
            ],
            'listing' => ListingSummaryResource::make($item->listing)->resolve($request),
        ];
    }
}
