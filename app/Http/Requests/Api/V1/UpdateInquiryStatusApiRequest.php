<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Customers\Enums\InquiryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInquiryStatusApiRequest extends FormRequest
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
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'assigned_agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'closed_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
