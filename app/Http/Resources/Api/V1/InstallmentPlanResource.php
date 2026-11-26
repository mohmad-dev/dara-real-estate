<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Properties\Models\InstallmentPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InstallmentPlan
 */
class InstallmentPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan_name_ar' => $this->plan_name_ar,
            'is_primary' => $this->is_primary,
            'total_price' => (string) $this->total_price,
            'down_payment' => (string) $this->down_payment,
            'remaining_balance' => (string) $this->remaining_balance,
            'installments_count' => $this->installments_count,
            'installment_amount' => (string) $this->installment_amount,
            'frequency' => $this->frequency->value,
            'frequency_label' => $this->frequency->label(),
            'extra_payments' => $this->extra_payments,
            'delivery_date' => $this->delivery_date?->toDateString(),
            'extra_fees' => (string) $this->extra_fees,
            'extra_fees_notes' => $this->extra_fees_notes,
            'developer_or_seller' => $this->developer_or_seller,
        ];
    }
}
