<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitOwnerPropertyApiRequest extends FormRequest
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
            'owner_name' => ['required', 'string', 'min:3', 'max:200'],
            'owner_phone' => ['required', 'string', 'min:8', 'max:32'],
            'owner_secondary_phone' => ['nullable', 'string', 'min:8', 'max:32'],
            'owner_type' => ['required', Rule::enum(OwnerType::class)],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'category' => ['required', Rule::enum(PropertyCategory::class)],
            'finishing_status' => ['required', Rule::enum(FinishingStatus::class)],
            'area_sqm' => ['required', 'numeric', 'min:10', 'max:100000'],
            'rooms_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'floor_number' => ['nullable', 'integer', 'min:-5', 'max:100'],
            'total_floors' => ['nullable', 'integer', 'min:1', 'max:100'],
            'title_ar' => ['required', 'string', 'min:5', 'max:200'],
            'address_details_ar' => ['nullable', 'string', 'max:500'],
            'description_ar' => ['nullable', 'string', 'max:3000'],
            'offer_type' => ['required', Rule::enum(OfferType::class)],
            'asking_price' => ['required', 'numeric', 'min:100'],
            'rent_period' => ['nullable', Rule::enum(RentPeriod::class)],
            'accepts_cash' => ['boolean'],
            'cash_price' => ['nullable', 'numeric', 'min:100'],
            'accepts_installments' => ['boolean'],
            'is_negotiable' => ['boolean'],
            'owner_consent_granted' => ['accepted'],
            'marketing_consent_granted' => ['boolean'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
