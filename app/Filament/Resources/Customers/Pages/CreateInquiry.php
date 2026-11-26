<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\InquiryType;
use App\Filament\Resources\Customers\InquiryResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateInquiry extends CreateRecord
{
    protected static string $resource = InquiryResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateInquiryAction::class)->execute(
            new CreateInquiryData(
                customerName: (string) $data['customer_name'],
                customerPhone: (string) $data['customer_phone'],
                inquiryType: InquiryType::from((string) $data['inquiry_type']),
                propertyId: isset($data['property_id']) ? (int) $data['property_id'] : null,
                preferredDate: isset($data['preferred_date']) ? (string) $data['preferred_date'] : null,
                message: isset($data['message']) ? (string) $data['message'] : null,
                preferredContactChannel: ContactChannel::from((string) $data['preferred_contact_channel']),
                contactConsentGranted: (bool) ($data['contact_consent_granted'] ?? true),
                marketingConsentGranted: (bool) ($data['marketing_consent_granted'] ?? false),
                sourceIp: request()->ip(),
            ),
            $actor,
        );
    }
}
