<?php

namespace App\Filament\Resources\Deals;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Actions\CancelReservationAction;
use App\Domains\Deals\Data\CancelReservationData;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Deals\Pages\CreateReservation;
use App\Filament\Resources\Deals\Pages\ListReservations;
use App\Filament\Resources\Deals\RelationManagers\HistoriesRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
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
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('deals.reservations.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('deals.reservations.plural');
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<Reservation>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Reservation> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('deals.reservations.sections.details'))
                ->columns(2)
                ->schema([
                    Select::make('property_id')
                        ->label(__('deals.reservations.fields.property'))
                        ->options(fn (): array => Property::query()
                            ->where('availability_status', AvailabilityStatus::Available->value)
                            ->orderByDesc('id')
                            ->pluck('code', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('customer_id')
                        ->label(__('deals.reservations.fields.customer'))
                        ->options(function (): array {
                            $actor = Filament::auth()->user();

                            return $actor instanceof User
                                ? Customer::query()->visibleTo($actor)->orderByDesc('id')->pluck('name', 'id')->all()
                                : [];
                        })
                        ->searchable()
                        ->required(),
                    Select::make('deal_id')
                        ->label(__('deals.reservations.fields.deal'))
                        ->options(fn (): array => Deal::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->searchable(),
                    TextInput::make('deposit_amount')
                        ->label(__('deals.reservations.fields.deposit_amount'))
                        ->numeric()
                        ->minValue(0)
                        ->default('0.00')
                        ->required(),
                    DateTimePicker::make('expires_at')
                        ->label(__('deals.reservations.fields.expires_at'))
                        ->required(),
                    Textarea::make('reason')
                        ->label(__('deals.reservations.fields.reason'))
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('property.code')
                    ->label(__('deals.reservations.fields.property'))
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('deals.reservations.fields.customer'))
                    ->searchable(),
                TextColumn::make('deal.code')
                    ->label(__('deals.reservations.fields.deal'))
                    ->placeholder('—'),
                TextColumn::make('deposit_amount')
                    ->label(__('deals.reservations.fields.deposit_amount')),
                TextColumn::make('status')
                    ->label(__('deals.reservations.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ReservationStatus $state): string => $state->label())
                    ->color(fn (ReservationStatus $state): string => match ($state) {
                        ReservationStatus::Active => 'warning',
                        ReservationStatus::Converted => 'success',
                        ReservationStatus::Expired, ReservationStatus::Cancelled => 'gray',
                    }),
                TextColumn::make('expires_at')
                    ->label(__('deals.reservations.fields.expires_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('createdBy.name')
                    ->label(__('deals.reservations.fields.created_by')),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label(__('deals.reservations.actions.cancel'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Reservation $record): bool => $record->status === ReservationStatus::Active
                        && (bool) Filament::auth()->user()?->can('manage', $record))
                    ->schema([
                        Textarea::make('reason')
                            ->label(__('deals.reservations.fields.reason'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (Reservation $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(CancelReservationAction::class)->execute(
                            $record,
                            new CancelReservationData((string) $data['reason']),
                            $actor,
                        );

                        Notification::make()->title(__('deals.reservations.actions.cancelled_notice'))->warning()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            HistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReservations::route('/'),
            'create' => CreateReservation::route('/create'),
        ];
    }
}
