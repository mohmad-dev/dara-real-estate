<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Enums\OfferType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerPortalChangeRequest extends FormRequest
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
        $allowedTypes = array_values(array_filter(
            array_map(static fn (OwnerRequestType $type): string => $type->value, OwnerRequestType::cases()),
            static fn (string $value): bool => $value !== OwnerRequestType::NewSubmission->value,
        ));

        return [
            'property_code' => ['required', 'string', 'min:3', 'max:40'],
            'request_type' => ['required', Rule::in($allowedTypes)],
            'offer_type' => ['nullable', Rule::in(array_map(static fn (OfferType $t): string => $t->value, OfferType::cases()))],
            'new_asking_price' => ['nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
