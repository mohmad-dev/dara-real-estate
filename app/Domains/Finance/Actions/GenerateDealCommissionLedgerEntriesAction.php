<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Data\CreateLedgerEntryData;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Domains\Finance\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;

final class GenerateDealCommissionLedgerEntriesAction
{
    public function __construct(
        private readonly CreateLedgerEntryAction $createLedgerEntry,
    ) {}

    /**
     * @return list<LedgerEntry>
     */
    public function execute(Deal $deal): array
    {
        return DB::transaction(function () use ($deal): array {
            $alreadyExists = LedgerEntry::query()
                ->where('deal_id', $deal->getKey())
                ->whereIn('entry_type', [
                    LedgerEntryType::CommissionReceivable->value,
                    LedgerEntryType::AgentCommissionPayable->value,
                    LedgerEntryType::BrokerCommissionPayable->value,
                ])
                ->exists();

            if ($alreadyExists) {
                return [];
            }

            $snapshot = $deal->commission_snapshot;
            $created = [];

            $totalCommission = isset($snapshot['total_commission']) && is_numeric($snapshot['total_commission'])
                ? number_format((float) $snapshot['total_commission'], 2, '.', '')
                : '0.00';

            if (bccomp($totalCommission, '0.00', 2) > 0) {
                $receivablePartyType = ($snapshot['party_type'] ?? null) === 'owner' && $deal->owner_id !== null
                    ? LedgerPartyType::Owner
                    : null;

                $created[] = $this->createLedgerEntry->execute(new CreateLedgerEntryData(
                    entryType: LedgerEntryType::CommissionReceivable,
                    direction: LedgerDirection::Inflow,
                    description: "Brokerage commission receivable for deal {$deal->code}",
                    totalAmount: $totalCommission,
                    dealId: $deal->getKey(),
                    propertyId: $deal->property_id,
                    partyType: $receivablePartyType,
                    partyId: $receivablePartyType === LedgerPartyType::Owner ? $deal->owner_id : null,
                ));
            }

            $agentCommission = isset($snapshot['agent_commission']) && is_numeric($snapshot['agent_commission'])
                ? number_format((float) $snapshot['agent_commission'], 2, '.', '')
                : '0.00';

            if (bccomp($agentCommission, '0.00', 2) > 0) {
                $created[] = $this->createLedgerEntry->execute(new CreateLedgerEntryData(
                    entryType: LedgerEntryType::AgentCommissionPayable,
                    direction: LedgerDirection::Outflow,
                    description: "Agent commission split for deal {$deal->code}",
                    totalAmount: $agentCommission,
                    dealId: $deal->getKey(),
                    propertyId: $deal->property_id,
                    partyType: LedgerPartyType::User,
                    partyId: $deal->assigned_agent_id,
                ));
            }

            $brokerCommission = isset($snapshot['broker_commission']) && is_numeric($snapshot['broker_commission'])
                ? number_format((float) $snapshot['broker_commission'], 2, '.', '')
                : '0.00';

            if (bccomp($brokerCommission, '0.00', 2) > 0 && $deal->external_broker_id !== null) {
                $created[] = $this->createLedgerEntry->execute(new CreateLedgerEntryData(
                    entryType: LedgerEntryType::BrokerCommissionPayable,
                    direction: LedgerDirection::Outflow,
                    description: "External broker commission for deal {$deal->code}",
                    totalAmount: $brokerCommission,
                    dealId: $deal->getKey(),
                    propertyId: $deal->property_id,
                    partyType: LedgerPartyType::ExternalBroker,
                    partyId: $deal->external_broker_id,
                ));
            }

            return $created;
        });
    }
}
