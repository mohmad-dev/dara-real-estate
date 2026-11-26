<?php

namespace App\Filament\Resources\Finance\Pages;

use App\Domains\Finance\Actions\CreateLedgerEntryAction;
use App\Domains\Finance\Data\CreateLedgerEntryData;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Filament\Resources\Finance\LedgerEntryResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLedgerEntry extends CreateRecord
{
    protected static string $resource = LedgerEntryResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateLedgerEntryAction::class)->execute(
            new CreateLedgerEntryData(
                entryType: LedgerEntryType::from((string) $data['entry_type']),
                direction: LedgerDirection::from((string) $data['direction']),
                description: (string) $data['description'],
                totalAmount: number_format((float) $data['total_amount'], 2, '.', ''),
                dealId: isset($data['deal_id']) ? (int) $data['deal_id'] : null,
                propertyId: isset($data['property_id']) ? (int) $data['property_id'] : null,
                partyType: filled($data['party_type'] ?? null) ? LedgerPartyType::from((string) $data['party_type']) : null,
                partyId: isset($data['party_id']) ? (int) $data['party_id'] : null,
                dueDate: isset($data['due_date']) ? (string) $data['due_date'] : null,
            ),
            $actor,
        );
    }
}
