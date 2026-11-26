<?php

namespace App\Filament\Resources\Owners;

use App\Domains\Owners\Actions\LogOwnerCommunicationAction;
use App\Domains\Owners\Data\LogOwnerCommunicationData;
use App\Domains\Owners\Enums\CommunicationChannel;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Models\Owner;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Owners\Pages\CreateOwner;
use App\Filament\Resources\Owners\Pages\EditOwner;
use App\Filament\Resources\Owners\Pages\ListOwners;
use App\Filament\Resources\Owners\RelationManagers\CommunicationsRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OwnerResource extends Resource
{
    protected static ?string $model = Owner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.owners');
    }

    public static function getModelLabel(): string
    {
        return __('owners.owners.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('owners.owners.plural');
    }

    /**
     * @return Builder<Owner>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Owner> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('owners.owners.sections.identity'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('owners.owners.fields.name'))
                        ->required()
                        ->maxLength(200),
                    Select::make('owner_type')
                        ->label(__('owners.owners.fields.owner_type'))
                        ->options(OwnerType::options())
                        ->default(OwnerType::Individual->value)
                        ->required(),
                    TextInput::make('phone')
                        ->label(__('owners.owners.fields.phone'))
                        ->tel()
                        ->required(),
                    TextInput::make('secondary_phone')
                        ->label(__('owners.owners.fields.secondary_phone'))
                        ->tel(),
                ]),
            Section::make(__('owners.owners.sections.assignment'))
                ->columns(1)
                ->schema([
                    Select::make('assigned_agent_id')
                        ->label(__('owners.owners.fields.assigned_agent'))
                        ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                    Textarea::make('notes')
                        ->label(__('owners.owners.fields.notes'))
                        ->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('owners.owners.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('owner_type')
                    ->label(__('owners.owners.fields.owner_type'))
                    ->badge()
                    ->formatStateUsing(fn (OwnerType $state): string => $state->label()),
                TextColumn::make('masked_phone')
                    ->label(__('owners.owners.fields.masked_phone'))
                    ->state(fn (Owner $record): string => $record->maskedPhone()),
                TextColumn::make('assignedAgent.name')
                    ->label(__('owners.owners.fields.assigned_agent'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('owners.owners.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reveal_phone')
                    ->label(__('owners.owners.actions.reveal_phone'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->visible(fn (Owner $record): bool => (bool) Filament::auth()->user()?->can('revealPhone', $record))
                    ->action(function (Owner $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        activity()
                            ->causedBy($actor)
                            ->performedOn($record)
                            ->event('phone_revealed')
                            ->log('Owner phone revealed');

                        Notification::make()
                            ->title(__('owners.owners.actions.revealed_phone_title'))
                            ->body((string) $record->phone_encrypted)
                            ->info()
                            ->send();
                    }),
                Action::make('log_communication')
                    ->label(__('owners.owners.actions.log_communication'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->visible(fn (Owner $record): bool => (bool) Filament::auth()->user()?->can('logCommunication', $record))
                    ->schema([
                        Select::make('channel')
                            ->label(__('owners.owners.communications.channel'))
                            ->options(CommunicationChannel::options())
                            ->default(CommunicationChannel::Call->value)
                            ->required(),
                        Select::make('property_id')
                            ->label(__('owners.owners.communications.property_id'))
                            ->options(fn (Owner $record): array => Property::query()
                                ->where('owner_id', $record->getKey())
                                ->pluck('code', 'id')
                                ->all())
                            ->searchable(),
                        Textarea::make('summary')
                            ->label(__('owners.owners.communications.summary'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Owner $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(LogOwnerCommunicationAction::class)->execute(
                            new LogOwnerCommunicationData(
                                ownerId: $record->getKey(),
                                channel: CommunicationChannel::from((string) $data['channel']),
                                summary: (string) $data['summary'],
                                propertyId: isset($data['property_id']) ? (int) $data['property_id'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('owners.owners.actions.communication_logged'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CommunicationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwners::route('/'),
            'create' => CreateOwner::route('/create'),
            'edit' => EditOwner::route('/{record}/edit'),
        ];
    }
}
