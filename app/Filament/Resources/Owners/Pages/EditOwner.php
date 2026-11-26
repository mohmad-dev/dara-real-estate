<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Models\Owner;
use App\Filament\Resources\Owners\OwnerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOwner extends EditRecord
{
    protected static string $resource = OwnerResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $actor = Filament::auth()->user();

        if ($record instanceof Owner && $actor instanceof User && $actor->can('revealPhone', $record)) {
            $data['phone'] = (string) $record->phone_encrypted;
            $data['secondary_phone'] = $record->secondary_phone_encrypted;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User && $record instanceof Owner);

        return app(UpsertOwnerAction::class)->execute(
            new UpsertOwnerData(
                name: (string) $data['name'],
                phone: (string) $data['phone'],
                ownerType: OwnerType::from((string) $data['owner_type']),
                secondaryPhone: isset($data['secondary_phone']) ? (string) $data['secondary_phone'] : null,
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                assignedAgentId: isset($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
            ),
            $actor,
            $record,
        );
    }
}
