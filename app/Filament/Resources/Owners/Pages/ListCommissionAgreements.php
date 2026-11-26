<?php

namespace App\Filament\Resources\Owners\Pages;

use App\Filament\Resources\Owners\CommissionAgreementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCommissionAgreements extends ListRecords
{
    protected static string $resource = CommissionAgreementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
