<?php

namespace App\Domains\Deals\Support;

use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;

final class CommissionSnapshotCalculator
{
    /**
     * @return array{
     *     agreement_id: ?int,
     *     snapshot: array<string, mixed>
     * }
     */
    public static function buildInitialSnapshot(
        Property $property,
        Listing $listing,
        int $assignedAgentId,
        ?string $basePrice,
        ?int $explicitAgreementId = null,
    ): array {
        $primaryAgreement = $explicitAgreementId !== null
            ? CommissionAgreement::query()->findOrFail($explicitAgreementId)
            : self::findActiveAgreement(
                partyTypes: array_filter([
                    $property->owner_id !== null ? [AgreementPartyType::Owner, $property->owner_id] : null,
                    [AgreementPartyType::StaffAgent, $assignedAgentId],
                ]),
                offerType: $listing->offer_type,
            );

        $brokerAgreement = $property->external_broker_id !== null
            ? self::findActiveAgreement(
                partyTypes: [[AgreementPartyType::ExternalBroker, $property->external_broker_id]],
                offerType: $listing->offer_type,
            )
            : null;

        $snapshot = [
            'currency' => 'EGP',
            'agreement_id' => $primaryAgreement?->getKey(),
            'agreement_version' => $primaryAgreement?->version_number,
            'party_type' => $primaryAgreement?->party_type->value,
            'calculation_type' => $primaryAgreement?->calculation_type->value,
            'rate_or_amount' => $primaryAgreement?->rate_or_amount,
            'agent_split_percent' => $primaryAgreement?->agent_split_percent,
            'broker_agreement_id' => $brokerAgreement?->getKey(),
            'broker_agreement_version' => $brokerAgreement?->version_number,
            'broker_calculation_type' => $brokerAgreement?->calculation_type->value,
            'broker_rate_or_amount' => $brokerAgreement?->rate_or_amount,
            'rent_period' => $listing->rent_period?->value,
            'total_commission' => '0.00',
            'agent_commission' => '0.00',
            'broker_commission' => '0.00',
        ];

        if ($basePrice !== null && bccomp($basePrice, '0.00', 2) > 0) {
            $snapshot = self::recalculate($snapshot, $basePrice);
        }

        return [
            'agreement_id' => $primaryAgreement?->getKey(),
            'snapshot' => $snapshot,
        ];
    }

    /**
     * Recalculates EGP totals strictly from the pinned snapshot terms without re-querying live agreements.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public static function recalculate(array $snapshot, string $dealAmount): array
    {
        $rentPeriod = isset($snapshot['rent_period']) && is_string($snapshot['rent_period'])
            ? RentPeriod::tryFrom($snapshot['rent_period'])
            : null;

        $totalCommission = self::computeComponent(
            calculationType: isset($snapshot['calculation_type']) && is_string($snapshot['calculation_type'])
                ? CommissionCalculationType::tryFrom($snapshot['calculation_type'])
                : null,
            rateOrAmount: isset($snapshot['rate_or_amount']) ? (string) $snapshot['rate_or_amount'] : null,
            dealAmount: $dealAmount,
            rentPeriod: $rentPeriod,
        );

        $agentSplit = isset($snapshot['agent_split_percent']) && is_numeric($snapshot['agent_split_percent'])
            ? (string) $snapshot['agent_split_percent']
            : null;

        $agentCommission = ($agentSplit !== null && bccomp($totalCommission, '0.00', 2) > 0)
            ? bcdiv(bcmul($totalCommission, $agentSplit, 4), '100', 2)
            : '0.00';

        $brokerCommission = self::computeComponent(
            calculationType: isset($snapshot['broker_calculation_type']) && is_string($snapshot['broker_calculation_type'])
                ? CommissionCalculationType::tryFrom($snapshot['broker_calculation_type'])
                : null,
            rateOrAmount: isset($snapshot['broker_rate_or_amount']) ? (string) $snapshot['broker_rate_or_amount'] : null,
            dealAmount: $dealAmount,
            rentPeriod: $rentPeriod,
        );

        $snapshot['total_commission'] = $totalCommission;
        $snapshot['agent_commission'] = $agentCommission;
        $snapshot['broker_commission'] = $brokerCommission;

        return $snapshot;
    }

    private static function computeComponent(
        ?CommissionCalculationType $calculationType,
        ?string $rateOrAmount,
        string $dealAmount,
        ?RentPeriod $rentPeriod,
    ): string {
        if ($calculationType === null || $rateOrAmount === null || ! is_numeric($rateOrAmount)) {
            return '0.00';
        }

        return match ($calculationType) {
            CommissionCalculationType::Percentage => bcdiv(bcmul($dealAmount, $rateOrAmount, 4), '100', 2),
            CommissionCalculationType::Fixed => number_format((float) $rateOrAmount, 2, '.', ''),
            CommissionCalculationType::RentMonths => self::computeRentMonths($dealAmount, $rateOrAmount, $rentPeriod),
        };
    }

    private static function computeRentMonths(string $dealAmount, string $months, ?RentPeriod $rentPeriod): string
    {
        $monthlyBasis = $rentPeriod === RentPeriod::Yearly
            ? bcdiv($dealAmount, '12', 4)
            : $dealAmount;

        return bcmul($monthlyBasis, $months, 2);
    }

    /**
     * @param  array<int, array{0: AgreementPartyType, 1: int}>  $partyTypes
     */
    private static function findActiveAgreement(array $partyTypes, OfferType $offerType): ?CommissionAgreement
    {
        $exactOffer = $offerType === OfferType::Rent ? AgreementOfferType::Rent->value : AgreementOfferType::Sale->value;

        foreach ($partyTypes as [$partyType, $partyId]) {
            /** @var ?CommissionAgreement $exact */
            $exact = CommissionAgreement::query()
                ->active()
                ->where('party_type', $partyType->value)
                ->where('party_id', $partyId)
                ->where('offer_type', $exactOffer)
                ->orderByDesc('version_number')
                ->first();

            if ($exact !== null) {
                return $exact;
            }

            /** @var ?CommissionAgreement $all */
            $all = CommissionAgreement::query()
                ->active()
                ->where('party_type', $partyType->value)
                ->where('party_id', $partyId)
                ->where('offer_type', AgreementOfferType::All->value)
                ->orderByDesc('version_number')
                ->first();

            if ($all !== null) {
                return $all;
            }
        }

        return null;
    }
}
