<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Data\CreateLedgerEntryData;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Events\LedgerEntryCreated;
use App\Domains\Finance\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateLedgerEntryAction
{
    public function execute(CreateLedgerEntryData $data, ?User $actor = null): LedgerEntry
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('create', LedgerEntry::class);
        }

        if (bccomp($data->totalAmount, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Ledger entry total amount cannot be negative.');
        }

        if (trim($data->description) === '') {
            throw new InvalidArgumentException('Ledger entry description is required.');
        }

        $entry = DB::transaction(function () use ($data): LedgerEntry {
            return LedgerEntry::create([
                'deal_id' => $data->dealId,
                'property_id' => $data->propertyId,
                'entry_type' => $data->entryType,
                'direction' => $data->direction,
                'party_type' => $data->partyType,
                'party_id' => $data->partyId,
                'description' => trim($data->description),
                'total_amount' => $data->totalAmount,
                'paid_amount' => '0.00',
                'outstanding_amount' => $data->totalAmount,
                'status' => LedgerEntryStatus::Pending,
                'due_date' => $data->dueDate,
            ]);
        });

        LedgerEntryCreated::dispatch(
            (int) $entry->getKey(),
            $entry->entry_type->value,
            $entry->direction->value,
            $entry->total_amount,
        );

        return $entry;
    }
}
