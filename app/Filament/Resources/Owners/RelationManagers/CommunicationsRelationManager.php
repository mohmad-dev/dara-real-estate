<?php

namespace App\Filament\Resources\Owners\RelationManagers;

use App\Domains\Owners\Enums\CommunicationChannel;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CommunicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'communications';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('owners.owners.communications.title');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('channel')
                ->label(__('owners.owners.communications.channel'))
                ->badge()
                ->formatStateUsing(fn (CommunicationChannel $state): string => $state->label()),
            TextColumn::make('user.name')
                ->label(__('owners.owners.communications.user')),
            TextColumn::make('summary')
                ->label(__('owners.owners.communications.summary'))
                ->limit(60),
            TextColumn::make('communicated_at')
                ->label(__('owners.owners.communications.communicated_at'))
                ->dateTime()
                ->sortable(),
        ]);
    }
}
