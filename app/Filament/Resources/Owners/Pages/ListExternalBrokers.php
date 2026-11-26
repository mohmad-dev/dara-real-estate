<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Filament\Resources\Owners\ExternalBrokerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExternalBrokers extends ListRecords
{
    protected static string $resource = ExternalBrokerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
