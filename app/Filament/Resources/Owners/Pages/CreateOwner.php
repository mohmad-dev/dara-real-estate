<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\OwnerType;
use App\Filament\Resources\Owners\OwnerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOwner extends CreateRecord
{
    protected static string $resource = OwnerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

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
        );
    }
}
