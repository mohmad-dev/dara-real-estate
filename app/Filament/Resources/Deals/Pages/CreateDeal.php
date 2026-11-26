<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Domains\Deals\Actions\CreateDealAction;
use App\Domains\Deals\Data\CreateDealData;
use App\Domains\Deals\Enums\PaymentMode;
use App\Filament\Resources\Deals\DealResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDeal extends CreateRecord
{
    protected static string $resource = DealResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateDealAction::class)->execute(
            new CreateDealData(
                propertyId: (int) $data['property_id'],
                listingId: (int) $data['listing_id'],
                customerId: (int) $data['customer_id'],
                assignedAgentId: (int) $data['assigned_agent_id'],
                paymentMode: PaymentMode::from((string) $data['payment_mode']),
                installmentPlanId: isset($data['installment_plan_id']) ? (int) $data['installment_plan_id'] : null,
                agreedPrice: filled($data['agreed_price'] ?? null) ? number_format((float) $data['agreed_price'], 2, '.', '') : null,
                commissionAgreementId: isset($data['commission_agreement_id']) ? (int) $data['commission_agreement_id'] : null,
            ),
            $actor,
        );
    }
}
