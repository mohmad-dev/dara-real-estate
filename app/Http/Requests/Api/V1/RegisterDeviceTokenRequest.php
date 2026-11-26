<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::in(['android', 'ios', 'web'])],
            'token' => ['required', 'string', 'min:10', 'max:512'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
