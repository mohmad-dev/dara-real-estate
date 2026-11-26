<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class OwnerPortalLoginRequest extends FormRequest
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
            'owner_phone' => ['required', 'string', 'min:8', 'max:32'],
            'reference_code' => ['required', 'string', 'min:3', 'max:40'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
