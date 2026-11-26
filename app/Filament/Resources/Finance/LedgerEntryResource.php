<?php

namespace App\Filament\Resources\Finance;

use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Actions\RecordPaymentAction;
use App\Domains\Finance\Actions\VoidLedgerEntryAction;
use App\Domains\Finance\Data\RecordPaymentData;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Domains\Finance\Enums\PaymentMethod;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Finance\Pages\CreateLedgerEntry;
use App\Filament\Resources\Finance\Pages\ListLedgerEntries;
use App\Filament\Resources\Finance\RelationManagers\PaymentsRelationManager;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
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

class LedgerEntryResource extends Resource
{
    protected static ?string $model = LedgerEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.finance');
    }

    public static function getModelLabel(): string
    {
        return __('finance.ledger.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.ledger.plural');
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
     * @return Builder<LedgerEntry>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<LedgerEntry> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.ledger.sections.details'))
                ->columns(2)
                ->schema([
                    Select::make('entry_type')
                        ->label(__('finance.ledger.fields.entry_type'))
                        ->options(LedgerEntryType::options())
                        ->required(),
                    Select::make('direction')
                        ->label(__('finance.ledger.fields.direction'))
                        ->options(LedgerDirection::options())
                        ->required(),
                    Select::make('deal_id')
                        ->label(__('finance.ledger.fields.deal'))
                        ->options(fn (): array => Deal::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->searchable(),
                    Select::make('property_id')
                        ->label(__('finance.ledger.fields.property'))
                        ->options(fn (): array => Property::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->searchable(),
                    Select::make('party_type')
                        ->label(__('finance.ledger.fields.party_type'))
                        ->options(LedgerPartyType::options()),
                    TextInput::make('party_id')
                        ->label(__('finance.ledger.fields.party_id'))
                        ->numeric(),
                ]),
            Section::make(__('finance.ledger.sections.amounts'))
                ->columns(2)
                ->schema([
                    TextInput::make('total_amount')
                        ->label(__('finance.ledger.fields.total_amount'))
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    DatePicker::make('due_date')
                        ->label(__('finance.ledger.fields.due_date')),
                    Textarea::make('description')
                        ->label(__('finance.ledger.fields.description'))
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
                TextColumn::make('deal.code')
                    ->label(__('finance.ledger.fields.deal'))
                    ->placeholder('—'),
                TextColumn::make('entry_type')
                    ->label(__('finance.ledger.fields.entry_type'))
                    ->badge()
                    ->formatStateUsing(fn (LedgerEntryType $state): string => $state->label()),
                TextColumn::make('direction')
                    ->label(__('finance.ledger.fields.direction'))
                    ->badge()
                    ->formatStateUsing(fn (LedgerDirection $state): string => $state->label())
                    ->color(fn (LedgerDirection $state): string => $state === LedgerDirection::Inflow ? 'success' : 'warning'),
                TextColumn::make('total_amount')
                    ->label(__('finance.ledger.fields.total_amount')),
                TextColumn::make('paid_amount')
                    ->label(__('finance.ledger.fields.paid_amount')),
                TextColumn::make('outstanding_amount')
                    ->label(__('finance.ledger.fields.outstanding_amount')),
                TextColumn::make('status')
                    ->label(__('finance.ledger.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (LedgerEntryStatus $state): string => $state->label())
                    ->color(fn (LedgerEntryStatus $state): string => match ($state) {
                        LedgerEntryStatus::Paid => 'success',
                        LedgerEntryStatus::PartiallyPaid => 'info',
                        LedgerEntryStatus::Pending => 'warning',
                        LedgerEntryStatus::Void => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('record_payment')
                    ->label(__('finance.ledger.actions.record_payment'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->visible(fn (LedgerEntry $record): bool => in_array($record->status, [LedgerEntryStatus::Pending, LedgerEntryStatus::PartiallyPaid], true)
                        && (bool) Filament::auth()->user()?->can('recordPayment', $record))
                    ->schema([
                        TextInput::make('amount')
                            ->label(__('finance.payments.amount'))
                            ->numeric()
                            ->minValue(0.01)
                            ->default(fn (LedgerEntry $record): string => $record->outstanding_amount)
                            ->required(),
                        Select::make('payment_method')
                            ->label(__('finance.payments.payment_method'))
                            ->options(PaymentMethod::options())
                            ->default(PaymentMethod::Cash->value)
                            ->required(),
                        TextInput::make('reference_number')
                            ->label(__('finance.payments.reference_number'))
                            ->maxLength(100),
                        DateTimePicker::make('paid_at')
                            ->label(__('finance.payments.paid_at'))
                            ->default(now()),
                        Textarea::make('notes')
                            ->label(__('finance.payments.notes'))
                            ->rows(2),
                    ])
                    ->action(function (LedgerEntry $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(RecordPaymentAction::class)->execute(
                            $record,
                            new RecordPaymentData(
                                amount: number_format((float) $data['amount'], 2, '.', ''),
                                paymentMethod: PaymentMethod::from((string) $data['payment_method']),
                                referenceNumber: isset($data['reference_number']) ? (string) $data['reference_number'] : null,
                                paidAt: filled($data['paid_at'] ?? null) ? CarbonImmutable::parse((string) $data['paid_at']) : null,
                                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('finance.ledger.actions.payment_recorded_notice'))->success()->send();
                    }),
                Action::make('void')
                    ->label(__('finance.ledger.actions.void'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (LedgerEntry $record): bool => $record->status === LedgerEntryStatus::Pending
                        && bccomp($record->paid_amount, '0.00', 2) === 0
                        && (bool) Filament::auth()->user()?->can('void', $record))
                    ->action(function (LedgerEntry $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(VoidLedgerEntryAction::class)->execute($record, $actor);

                        Notification::make()->title(__('finance.ledger.actions.voided_notice'))->warning()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLedgerEntries::route('/'),
            'create' => CreateLedgerEntry::route('/create'),
        ];
    }
}
