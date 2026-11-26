<?php

namespace App\Filament\Resources\Deals\RelationManagers;

use App\Domains\Deals\Enums\ReservationStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('deals.reservations.histories.title');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('from_status')
                ->label(__('deals.reservations.histories.from_status'))
                ->placeholder('—'),
            TextColumn::make('to_status')
                ->label(__('deals.reservations.histories.to_status'))
                ->badge()
                ->formatStateUsing(fn (ReservationStatus $state): string => $state->label()),
            TextColumn::make('reason')
                ->label(__('deals.reservations.histories.reason'))
                ->limit(50),
            TextColumn::make('changedBy.name')
                ->label(__('deals.reservations.histories.changed_by'))
                ->placeholder('System'),
            TextColumn::make('created_at')
                ->label(__('deals.reservations.histories.created_at'))
                ->dateTime(),
        ]);
    }
}
