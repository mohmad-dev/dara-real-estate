<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Customers\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Inquiry
 */
class StaffInquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inquiry_type' => $this->inquiry_type->value,
            'inquiry_type_label' => $this->inquiry_type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'preferred_date' => $this->preferred_date?->toDateString(),
            'message' => $this->message,
            'closed_reason' => $this->closed_reason,
            'customer' => $this->customer !== null ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'masked_phone' => $this->customer->maskedPhone(),
            ] : null,
            'property' => $this->property !== null ? [
                'id' => $this->property->id,
                'code' => $this->property->code,
                'title_ar' => $this->property->title_ar,
            ] : null,
            'listing' => $this->listing !== null ? [
                'id' => $this->listing->id,
                'offer_type' => $this->listing->offer_type->value,
                'offer_type_label' => $this->listing->offer_type->label(),
                'asking_price' => (string) $this->listing->asking_price,
            ] : null,
            'assigned_agent' => $this->assignedAgent !== null ? [
                'id' => $this->assignedAgent->id,
                'name' => $this->assignedAgent->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
