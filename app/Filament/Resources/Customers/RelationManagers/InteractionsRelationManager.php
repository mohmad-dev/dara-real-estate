<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Domains\Customers\Actions\CompleteFollowUpAction;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InteractionsRelationManager extends RelationManager
{
    protected static string $relationship = 'interactions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.interactions.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')
                    ->label(__('customers.interactions.fields.channel'))
                    ->badge()
                    ->formatStateUsing(fn (InteractionChannel $state): string => $state->label()),
                TextColumn::make('user.name')
                    ->label(__('customers.interactions.fields.user')),
                TextColumn::make('summary')
                    ->label(__('customers.interactions.fields.summary'))
                    ->limit(60),
                TextColumn::make('next_follow_up_at')
                    ->label(__('customers.interactions.fields.next_follow_up_at'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('follow_up_completed_at')
                    ->label(__('customers.interactions.fields.follow_up_completed_at'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('complete_follow_up')
                    ->label(__('customers.interactions.actions.complete_follow_up'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (CustomerInteraction $record): bool => $record->next_follow_up_at !== null
                        && $record->follow_up_completed_at === null)
                    ->action(function (CustomerInteraction $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(CompleteFollowUpAction::class)->execute($record, $actor);

                        Notification::make()
                            ->title(__('customers.interactions.actions.follow_up_completed'))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
