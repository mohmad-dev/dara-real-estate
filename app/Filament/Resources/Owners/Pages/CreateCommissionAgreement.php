<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Filament\Resources\Owners\CommissionAgreementResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCommissionAgreement extends CreateRecord
{
    protected static string $resource = CommissionAgreementResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateCommissionAgreementVersionAction::class)->execute(
            new CreateCommissionAgreementData(
                partyType: AgreementPartyType::from((string) $data['party_type']),
                partyId: (int) $data['party_id'],
                offerType: AgreementOfferType::from((string) $data['offer_type']),
                calculationType: CommissionCalculationType::from((string) $data['calculation_type']),
                rateOrAmount: number_format((float) $data['rate_or_amount'], 4, '.', ''),
                effectiveFrom: (string) $data['effective_from'],
                effectiveTo: isset($data['effective_to']) && $data['effective_to'] !== '' ? (string) $data['effective_to'] : null,
                agentSplitPercent: isset($data['agent_split_percent']) && $data['agent_split_percent'] !== ''
                    ? number_format((float) $data['agent_split_percent'], 2, '.', '')
                    : null,
                termsNotes: isset($data['terms_notes']) ? (string) $data['terms_notes'] : null,
            ),
            $actor,
        );
    }
}
