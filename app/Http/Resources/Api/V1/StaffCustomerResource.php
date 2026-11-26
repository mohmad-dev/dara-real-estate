<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Customers\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class StaffCustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $actor = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'masked_phone' => $this->resource->maskedPhone(),
            'preferred_contact_channel' => $this->preferred_contact_channel->value,
            'preferred_contact_channel_label' => $this->preferred_contact_channel->label(),
            'budget_min' => $this->budget_min !== null ? (string) $this->budget_min : null,
            'budget_max' => $this->budget_max !== null ? (string) $this->budget_max : null,
            'preferred_location_ids' => $this->preferred_location_ids,
            'desired_categories' => $this->desired_categories,
            'requirements_notes' => $this->requirements_notes,
            'assigned_agent' => $this->assignedAgent !== null ? [
                'id' => $this->assignedAgent->id,
                'name' => $this->assignedAgent->name,
            ] : null,
            'source' => $this->source->value,
            'source_label' => $this->source->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'can_reveal_phone' => $actor !== null && $actor->can('revealPhone', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
