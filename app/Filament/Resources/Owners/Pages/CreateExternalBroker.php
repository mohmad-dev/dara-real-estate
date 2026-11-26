<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Domains\Owners\Actions\SaveExternalBrokerAction;
use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Filament\Resources\Owners\ExternalBrokerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExternalBroker extends CreateRecord
{
    protected static string $resource = ExternalBrokerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(SaveExternalBrokerAction::class)->execute(
            new SaveExternalBrokerData(
                name: (string) $data['name'],
                phone: (string) $data['phone'],
                companyName: isset($data['company_name']) ? (string) $data['company_name'] : null,
                isActive: (bool) ($data['is_active'] ?? true),
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
            ),
            $actor,
        );
    }
}
