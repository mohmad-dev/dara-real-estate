<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Enums\OfferType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitOwnerChangeRequestApiRequest extends FormRequest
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
            'property_code' => ['required', 'string', 'min:3', 'max:32'],
            'request_type' => [
                'required',
                Rule::in([
                    OwnerRequestType::PriceChange->value,
                    OwnerRequestType::ReportSold->value,
                    OwnerRequestType::ReportRented->value,
                    OwnerRequestType::UpdateDetails->value,
                    OwnerRequestType::RemoveListing->value,
                ]),
            ],
            'offer_type' => ['nullable', Rule::enum(OfferType::class)],
            'new_asking_price' => ['nullable', 'numeric', 'min:100'],
            'new_title_ar' => ['nullable', 'string', 'min:5', 'max:200'],
            'new_description_ar' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
