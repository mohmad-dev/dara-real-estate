<?php

namespace App\Filament\Resources\Owners;

use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Filament\Resources\Owners\Pages\CreateCommissionAgreement;
use App\Filament\Resources\Owners\Pages\ListCommissionAgreements;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CommissionAgreementResource extends Resource
{
    protected static ?string $model = CommissionAgreement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.owners');
    }

    public static function getModelLabel(): string
    {
        return __('owners.commission_agreements.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('owners.commission_agreements.plural');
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
     * @return Builder<CommissionAgreement>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<CommissionAgreement> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('owners.commission_agreements.sections.party'))
                ->columns(2)
                ->schema([
                    Select::make('party_type')
                        ->label(__('owners.commission_agreements.fields.party_type'))
                        ->options(AgreementPartyType::options())
                        ->default(AgreementPartyType::Owner->value)
                        ->live()
                        ->required(),
                    Select::make('party_id')
                        ->label(__('owners.commission_agreements.fields.party_id'))
                        ->options(fn (Get $get): array => self::partyOptions((string) $get('party_type')))
                        ->searchable()
                        ->required(),
                    Select::make('offer_type')
                        ->label(__('owners.commission_agreements.fields.offer_type'))
                        ->options(AgreementOfferType::options())
                        ->default(AgreementOfferType::All->value)
                        ->required(),
                    Select::make('calculation_type')
                        ->label(__('owners.commission_agreements.fields.calculation_type'))
                        ->options(CommissionCalculationType::options())
                        ->default(CommissionCalculationType::Percentage->value)
                        ->required(),
                ]),
            Section::make(__('owners.commission_agreements.sections.terms'))
                ->columns(2)
                ->schema([
                    TextInput::make('rate_or_amount')
                        ->label(__('owners.commission_agreements.fields.rate_or_amount'))
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    TextInput::make('agent_split_percent')
                        ->label(__('owners.commission_agreements.fields.agent_split_percent'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100),
                    DatePicker::make('effective_from')
                        ->label(__('owners.commission_agreements.fields.effective_from'))
                        ->default(now()->toDateString())
                        ->required(),
                    DatePicker::make('effective_to')
                        ->label(__('owners.commission_agreements.fields.effective_to')),
                    Textarea::make('terms_notes')
                        ->label(__('owners.commission_agreements.fields.terms_notes'))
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
                TextColumn::make('party_type')
                    ->label(__('owners.commission_agreements.fields.party_type'))
                    ->badge()
                    ->formatStateUsing(fn (AgreementPartyType $state): string => $state->label()),
                TextColumn::make('party_name')
                    ->label(__('owners.commission_agreements.fields.party_name'))
                    ->state(fn (CommissionAgreement $record): string => self::resolvePartyName($record)),
                TextColumn::make('version_number')
                    ->label(__('owners.commission_agreements.fields.version_number'))
                    ->prefix('v')
                    ->sortable(),
                TextColumn::make('offer_type')
                    ->label(__('owners.commission_agreements.fields.offer_type'))
                    ->formatStateUsing(fn (AgreementOfferType $state): string => $state->label()),
                TextColumn::make('calculation_type')
                    ->label(__('owners.commission_agreements.fields.calculation_type'))
                    ->formatStateUsing(fn (CommissionCalculationType $state): string => $state->label()),
                TextColumn::make('rate_or_amount')
                    ->label(__('owners.commission_agreements.fields.rate_or_amount')),
                TextColumn::make('effective_from')
                    ->label(__('owners.commission_agreements.fields.effective_from'))
                    ->date(),
                IconColumn::make('is_active')
                    ->label(__('owners.commission_agreements.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('create_new_version')
                    ->label(__('owners.commission_agreements.actions.create_new_version'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->visible(fn (CommissionAgreement $record): bool => $record->is_active
                        && (bool) Filament::auth()->user()?->can('create', CommissionAgreement::class))
                    ->schema([
                        Select::make('calculation_type')
                            ->label(__('owners.commission_agreements.fields.calculation_type'))
                            ->options(CommissionCalculationType::options())
                            ->default(fn (CommissionAgreement $record): string => $record->calculation_type->value)
                            ->required(),
                        TextInput::make('rate_or_amount')
                            ->label(__('owners.commission_agreements.fields.rate_or_amount'))
                            ->numeric()
                            ->minValue(0)
                            ->default(fn (CommissionAgreement $record): string => $record->rate_or_amount)
                            ->required(),
                        TextInput::make('agent_split_percent')
                            ->label(__('owners.commission_agreements.fields.agent_split_percent'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(fn (CommissionAgreement $record): ?string => $record->agent_split_percent),
                        DatePicker::make('effective_from')
                            ->label(__('owners.commission_agreements.fields.effective_from'))
                            ->default(now()->toDateString())
                            ->required(),
                        Textarea::make('terms_notes')
                            ->label(__('owners.commission_agreements.fields.terms_notes'))
                            ->rows(2),
                    ])
                    ->action(function (CommissionAgreement $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(CreateCommissionAgreementVersionAction::class)->execute(
                            new CreateCommissionAgreementData(
                                partyType: $record->party_type,
                                partyId: $record->party_id,
                                offerType: $record->offer_type,
                                calculationType: CommissionCalculationType::from((string) $data['calculation_type']),
                                rateOrAmount: number_format((float) $data['rate_or_amount'], 4, '.', ''),
                                effectiveFrom: (string) $data['effective_from'],
                                agentSplitPercent: isset($data['agent_split_percent']) && $data['agent_split_percent'] !== ''
                                    ? number_format((float) $data['agent_split_percent'], 2, '.', '')
                                    : null,
                                termsNotes: isset($data['terms_notes']) ? (string) $data['terms_notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('owners.commission_agreements.actions.new_version_created'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<int|string, string>
     */
    private static function partyOptions(string $partyType): array
    {
        return match ($partyType) {
            AgreementPartyType::ExternalBroker->value => ExternalBroker::query()->orderBy('name')->pluck('name', 'id')->all(),
            AgreementPartyType::StaffAgent->value => User::query()->orderBy('name')->pluck('name', 'id')->all(),
            default => Owner::query()->orderBy('name')->pluck('name', 'id')->all(),
        };
    }

    private static function resolvePartyName(CommissionAgreement $record): string
    {
        $name = match ($record->party_type) {
            AgreementPartyType::Owner => Owner::query()->whereKey($record->party_id)->value('name'),
            AgreementPartyType::ExternalBroker => ExternalBroker::query()->whereKey($record->party_id)->value('name'),
            AgreementPartyType::StaffAgent => User::query()->whereKey($record->party_id)->value('name'),
        };

        return is_string($name) ? $name : "#{$record->party_id}";
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommissionAgreements::route('/'),
            'create' => CreateCommissionAgreement::route('/create'),
        ];
    }
}
