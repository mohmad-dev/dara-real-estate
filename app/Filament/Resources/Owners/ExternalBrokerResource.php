<?php

namespace App\Filament\Resources\Owners;

use App\Domains\Owners\Models\ExternalBroker;
use App\Filament\Resources\Owners\Pages\CreateExternalBroker;
use App\Filament\Resources\Owners\Pages\EditExternalBroker;
use App\Filament\Resources\Owners\Pages\ListExternalBrokers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ExternalBrokerResource extends Resource
{
    protected static ?string $model = ExternalBroker::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.owners');
    }

    public static function getModelLabel(): string
    {
        return __('owners.external_brokers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('owners.external_brokers.plural');
    }

    /**
     * @return Builder<ExternalBroker>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<ExternalBroker> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('owners.external_brokers.sections.identity'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('owners.external_brokers.fields.name'))
                        ->required()
                        ->maxLength(200),
                    TextInput::make('company_name')
                        ->label(__('owners.external_brokers.fields.company_name'))
                        ->maxLength(200),
                    TextInput::make('phone')
                        ->label(__('owners.external_brokers.fields.phone'))
                        ->tel()
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('owners.external_brokers.fields.is_active'))
                        ->default(true),
                    Textarea::make('notes')
                        ->label(__('owners.external_brokers.fields.notes'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('owners.external_brokers.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company_name')
                    ->label(__('owners.external_brokers.fields.company_name'))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('masked_phone')
                    ->label(__('owners.external_brokers.fields.masked_phone'))
                    ->state(fn (ExternalBroker $record): string => $record->maskedPhone()),
                IconColumn::make('is_active')
                    ->label(__('owners.external_brokers.fields.is_active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('owners.external_brokers.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reveal_phone')
                    ->label(__('owners.external_brokers.actions.reveal_phone'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->visible(fn (ExternalBroker $record): bool => (bool) Filament::auth()->user()?->can('view', $record))
                    ->action(function (ExternalBroker $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        activity()
                            ->causedBy($actor)
                            ->performedOn($record)
                            ->event('phone_revealed')
                            ->log('External broker phone revealed');

                        Notification::make()
                            ->title(__('owners.external_brokers.actions.revealed_phone_title'))
                            ->body((string) $record->phone_encrypted)
                            ->info()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExternalBrokers::route('/'),
            'create' => CreateExternalBroker::route('/create'),
            'edit' => EditExternalBroker::route('/{record}/edit'),
        ];
    }
}
