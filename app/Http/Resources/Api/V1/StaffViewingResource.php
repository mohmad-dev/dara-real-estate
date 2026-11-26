<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Viewings\Models\Viewing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Viewing
 */
class StaffViewingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'scheduled_at' => $this->scheduled_at->toIso8601String(),
            'rescheduled_from' => $this->rescheduled_from?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'customer_feedback' => $this->customer_feedback,
            'agent_notes' => $this->agent_notes,
            'property' => $this->property !== null ? [
                'id' => $this->property->id,
                'code' => $this->property->code,
                'title_ar' => $this->property->title_ar,
                'location_name_ar' => $this->property->location?->name_ar,
                'availability_status' => $this->property->availability_status->value,
                'availability_status_label' => $this->property->availability_status->label(),
            ] : null,
            'listing' => $this->listing !== null ? [
                'id' => $this->listing->id,
                'offer_type' => $this->listing->offer_type->value,
                'offer_type_label' => $this->listing->offer_type->label(),
                'asking_price' => (string) $this->listing->asking_price,
            ] : null,
            'customer' => $this->customer !== null ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'masked_phone' => $this->customer->maskedPhone(),
            ] : null,
            'agent' => $this->agent !== null ? [
                'id' => $this->agent->id,
                'name' => $this->agent->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
