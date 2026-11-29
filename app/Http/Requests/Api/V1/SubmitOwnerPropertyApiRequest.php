<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use App\Support\ArabicNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SubmitOwnerPropertyApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizeNumeric = static function (mixed $value): mixed {
            if (! is_string($value) && ! is_numeric($value)) {
                return $value;
            }

            return str_replace([',', '٬', ' '], '', ArabicNormalizer::digitsToAscii((string) $value));
        };

        $merge = [];
        foreach (['area_sqm', 'asking_price', 'cash_price', 'rooms_count', 'bathrooms_count', 'floor_number', 'total_floors'] as $field) {
            if ($this->has($field) && filled($this->input($field))) {
                $merge[$field] = $normalizeNumeric($this->input($field));
            }
        }

        foreach (['owner_phone', 'owner_secondary_phone'] as $phoneField) {
            if ($this->has($phoneField) && filled($this->input($phoneField))) {
                $merge[$phoneField] = ArabicNormalizer::digitsToAscii((string) $this->input($phoneField));
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return list<UploadedFile>
     */
    public function normalizedPhotos(): array
    {
        $raw = $this->file('photos');
        if ($raw === null) {
            return [];
        }

        $flattened = [];
        $walker = static function (mixed $item) use (&$walker, &$flattened): void {
            if ($item instanceof UploadedFile) {
                $flattened[] = $item;

                return;
            }

            if (is_array($item)) {
                foreach ($item as $child) {
                    $walker($child);
                }
            }
        };

        $walker($raw);

        return $flattened;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        /** @var array<string, mixed> $data */
        $data = parent::validationData();

        $photos = $this->normalizedPhotos();
        if ($photos !== []) {
            $data['photos'] = $photos;
        }

        return $data;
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
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,heif,avif,jfif,gif,bmp', 'max:10240'],
        ];
    }
}
