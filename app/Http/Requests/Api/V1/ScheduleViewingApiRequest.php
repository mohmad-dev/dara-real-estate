<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleViewingApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'scheduled_at' => ['required', 'date'],
            'listing_id' => ['nullable', 'integer', 'exists:listings,id'],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'agent_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
