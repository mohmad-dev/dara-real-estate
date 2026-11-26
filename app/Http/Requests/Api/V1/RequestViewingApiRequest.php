<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Properties\Enums\OfferType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestViewingApiRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'min:3', 'max:200'],
            'customer_phone' => ['required', 'string', 'min:8', 'max:32'],
            'offer_type' => ['nullable', Rule::enum(OfferType::class)],
            'preferred_date' => ['nullable', 'date'],
            'preferred_contact_channel' => ['nullable', Rule::enum(ContactChannel::class)],
            'message' => ['nullable', 'string', 'max:1500'],
            'contact_consent_granted' => ['accepted'],
            'marketing_consent_granted' => ['boolean'],
            'privacy_notice_version' => ['nullable', 'string', 'max:32'],
        ];
    }
}
