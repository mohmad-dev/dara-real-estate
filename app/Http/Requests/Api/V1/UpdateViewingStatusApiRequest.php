<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Viewings\Enums\ViewingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateViewingStatusApiRequest extends FormRequest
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
            'status' => ['required', Rule::enum(ViewingStatus::class)],
            'customer_feedback' => ['nullable', 'string', 'max:2000'],
            'agent_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
