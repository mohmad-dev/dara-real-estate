<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateCommissionAgreementVersionAction
{
    public function execute(CreateCommissionAgreementData $data, User $actor): CommissionAgreement
    {
        Gate::forUser($actor)->authorize('create', CommissionAgreement::class);

        $this->validatePayload($data);
        $this->assertPartyExists($data->partyType, $data->partyId);

        return DB::transaction(function () use ($data): CommissionAgreement {
            $baseQuery = CommissionAgreement::query()
                ->where('party_type', $data->partyType->value)
                ->where('party_id', $data->partyId)
                ->where('offer_type', $data->offerType->value);

            $previousVersions = (clone $baseQuery)->lockForUpdate()->get();
            $nextVersion = ((int) $previousVersions->max('version_number')) + 1;
            $effectiveFrom = CarbonImmutable::parse($data->effectiveFrom);

            foreach ($previousVersions as $previous) {
                if (! $previous->is_active) {
                    continue;
                }

                $closingDate = $previous->effective_to;
                if ($closingDate === null && $previous->effective_from->lessThan($effectiveFrom)) {
                    $closingDate = $effectiveFrom->subDay();
                }

                $previous->forceFill([
                    'is_active' => false,
                    'effective_to' => $closingDate?->toDateString(),
                ])->save();
            }

            return CommissionAgreement::create([
                'party_type' => $data->partyType,
                'party_id' => $data->partyId,
                'version_number' => $nextVersion,
                'effective_from' => $data->effectiveFrom,
                'effective_to' => $data->effectiveTo,
                'offer_type' => $data->offerType,
                'calculation_type' => $data->calculationType,
                'rate_or_amount' => $data->rateOrAmount,
                'agent_split_percent' => $data->agentSplitPercent,
                'terms_notes' => $data->termsNotes,
                'is_active' => true,
            ]);
        });
    }

    private function validatePayload(CreateCommissionAgreementData $data): void
    {
        if (bccomp($data->rateOrAmount, '0.0000', 4) < 0) {
            throw new InvalidArgumentException('Commission rate or amount cannot be negative.');
        }

        if ($data->calculationType === CommissionCalculationType::Percentage && bccomp($data->rateOrAmount, '100.0000', 4) > 0) {
            throw new InvalidArgumentException('Percentage commission rate cannot exceed 100.');
        }

        if ($data->agentSplitPercent !== null) {
            if (bccomp($data->agentSplitPercent, '0.00', 2) < 0 || bccomp($data->agentSplitPercent, '100.00', 2) > 0) {
                throw new InvalidArgumentException('Agent split percent must be between 0 and 100.');
            }
        }

        if ($data->effectiveTo !== null && CarbonImmutable::parse($data->effectiveTo)->lessThan(CarbonImmutable::parse($data->effectiveFrom))) {
            throw new InvalidArgumentException('Agreement end date cannot be before start date.');
        }
    }

    private function assertPartyExists(AgreementPartyType $partyType, int $partyId): void
    {
        $exists = match ($partyType) {
            AgreementPartyType::Owner => Owner::query()->whereKey($partyId)->exists(),
            AgreementPartyType::ExternalBroker => ExternalBroker::query()->whereKey($partyId)->exists(),
            AgreementPartyType::StaffAgent => User::query()->whereKey($partyId)->exists(),
        };

        if (! $exists) {
            throw new InvalidArgumentException("Agreement party {$partyType->value}#{$partyId} not found.");
        }
    }
}
