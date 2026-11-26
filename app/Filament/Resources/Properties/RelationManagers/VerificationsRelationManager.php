<?php

namespace App\Filament\Resources\Properties\RelationManagers;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VerificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'verifications';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('properties.verifications.plural');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('verifiedBy.name')
                ->label(__('properties.verifications.fields.verified_by')),
            TextColumn::make('trigger_type')
                ->label(__('properties.verifications.fields.trigger_type'))
                ->formatStateUsing(fn (VerificationTrigger $state): string => $state->label()),
            TextColumn::make('previous_availability_status')
                ->label(__('properties.verifications.fields.previous_status'))
                ->formatStateUsing(fn (AvailabilityStatus $state): string => $state->label()),
            TextColumn::make('resulting_availability_status')
                ->label(__('properties.verifications.fields.resulting_status'))
                ->formatStateUsing(fn (AvailabilityStatus $state): string => $state->label()),
            TextColumn::make('verification_method')
                ->label(__('properties.verifications.fields.method'))
                ->formatStateUsing(fn (VerificationMethod $state): string => $state->label()),
            TextColumn::make('verified_at')
                ->label(__('properties.verifications.fields.verified_at'))
                ->dateTime(),
            TextColumn::make('next_due_at')
                ->label(__('properties.verifications.fields.next_due_at'))
                ->dateTime(),
        ]);
    }
}
