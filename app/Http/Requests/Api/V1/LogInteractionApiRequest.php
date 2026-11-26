<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Customers\Enums\InteractionChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LogInteractionApiRequest extends FormRequest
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
            'channel' => ['required', Rule::enum(InteractionChannel::class)],
            'summary' => ['required', 'string', 'min:2', 'max:2000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ];
    }
}
