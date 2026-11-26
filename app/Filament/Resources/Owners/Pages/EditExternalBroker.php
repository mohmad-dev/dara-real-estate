<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Domains\Owners\Actions\SaveExternalBrokerAction;
use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Domains\Owners\Models\ExternalBroker;
use App\Filament\Resources\Owners\ExternalBrokerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditExternalBroker extends EditRecord
{
    protected static string $resource = ExternalBrokerResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        if ($record instanceof ExternalBroker) {
            $data['phone'] = (string) $record->phone_encrypted;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User && $record instanceof ExternalBroker);

        return app(SaveExternalBrokerAction::class)->execute(
            new SaveExternalBrokerData(
                name: (string) $data['name'],
                phone: (string) $data['phone'],
                companyName: isset($data['company_name']) ? (string) $data['company_name'] : null,
                isActive: (bool) ($data['is_active'] ?? true),
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
            ),
            $actor,
            $record,
        );
    }
}
