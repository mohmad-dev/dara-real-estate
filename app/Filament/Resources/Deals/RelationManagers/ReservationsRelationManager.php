<?php

namespace App\Filament\Resources\Deals\RelationManagers;

use App\Domains\Deals\Enums\ReservationStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReservationsRelationManager extends RelationManager
{
    protected static string $relationship = 'reservations';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('deals.reservations.plural');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('status')
                ->label(__('deals.reservations.fields.status'))
                ->badge()
                ->formatStateUsing(fn (ReservationStatus $state): string => $state->label()),
            TextColumn::make('deposit_amount')
                ->label(__('deals.reservations.fields.deposit_amount')),
            TextColumn::make('expires_at')
                ->label(__('deals.reservations.fields.expires_at'))
                ->dateTime(),
            TextColumn::make('reason')
                ->label(__('deals.reservations.fields.reason'))
                ->limit(40),
        ]);
    }
}
