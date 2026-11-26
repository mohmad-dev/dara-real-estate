<?php

namespace App\Filament\Resources\Deals;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Actions\CompleteDealAction;
use App\Domains\Deals\Actions\TransitionDealStatusAction;
use App\Domains\Deals\Data\CompleteDealData;
use App\Domains\Deals\Data\TransitionDealStatusData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Models\Deal;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Deals\Pages\CreateDeal;
use App\Filament\Resources\Deals\Pages\ListDeals;
use App\Filament\Resources\Deals\RelationManagers\ReservationsRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DealResource extends Resource
{
    protected static ?string $model = Deal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('deals.deals.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('deals.deals.plural');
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
     * @return Builder<Deal>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Deal> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('deals.deals.sections.core'))
                ->columns(2)
                ->schema([
                    Select::make('property_id')
                        ->label(__('deals.deals.fields.property'))
                        ->options(fn (): array => Property::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->live()
                        ->searchable()
                        ->required(),
                    Select::make('listing_id')
                        ->label(__('deals.deals.fields.listing'))
                        ->options(function (Get $get): array {
                            $propertyId = $get('property_id');
                            if (! is_numeric($propertyId)) {
                                return [];
                            }

                            return Listing::query()
                                ->where('property_id', (int) $propertyId)
                                ->get()
                                ->mapWithKeys(fn (Listing $l): array => [$l->id => "{$l->offer_type->label()} ({$l->asking_price})"])
                                ->all();
                        })
                        ->live()
                        ->required(),
                    Select::make('customer_id')
                        ->label(__('deals.deals.fields.customer'))
                        ->options(function (): array {
                            $actor = Filament::auth()->user();

                            return $actor instanceof User
                                ? Customer::query()->visibleTo($actor)->orderByDesc('id')->pluck('name', 'id')->all()
                                : [];
                        })
                        ->searchable()
                        ->required(),
                    Select::make('assigned_agent_id')
                        ->label(__('deals.deals.fields.assigned_agent'))
                        ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                ]),
            Section::make(__('deals.deals.sections.terms'))
                ->columns(2)
                ->schema([
                    Select::make('payment_mode')
                        ->label(__('deals.deals.fields.payment_mode'))
                        ->options(PaymentMode::options())
                        ->live()
                        ->required(),
                    Select::make('installment_plan_id')
                        ->label(__('deals.deals.fields.installment_plan'))
                        ->options(function (Get $get): array {
                            $listingId = $get('listing_id');
                            if (! is_numeric($listingId)) {
                                return [];
                            }

                            return InstallmentPlan::query()
                                ->where('listing_id', (int) $listingId)
                                ->where('is_active', true)
                                ->pluck('plan_name_ar', 'id')
                                ->all();
                        }),
                    TextInput::make('agreed_price')
                        ->label(__('deals.deals.fields.agreed_price'))
                        ->numeric()
                        ->minValue(1),
                    Select::make('commission_agreement_id')
                        ->label(__('deals.deals.fields.commission_agreement'))
                        ->options(fn (): array => CommissionAgreement::query()
                            ->active()
                            ->orderByDesc('id')
                            ->get()
                            ->mapWithKeys(fn (CommissionAgreement $a): array => [
                                $a->id => "{$a->party_type->label()} #{$a->party_id} (v{$a->version_number})",
                            ])
                            ->all())
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('deals.deals.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('property.code')
                    ->label(__('deals.deals.fields.property'))
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('deals.deals.fields.customer'))
                    ->searchable(),
                TextColumn::make('assignedAgent.name')
                    ->label(__('deals.deals.fields.assigned_agent')),
                TextColumn::make('payment_mode')
                    ->label(__('deals.deals.fields.payment_mode'))
                    ->formatStateUsing(fn (PaymentMode $state): string => $state->label()),
                TextColumn::make('pipeline_status')
                    ->label(__('deals.deals.fields.pipeline_status'))
                    ->badge()
                    ->formatStateUsing(fn (DealStatus $state): string => $state->label())
                    ->color(fn (DealStatus $state): string => match ($state) {
                        DealStatus::New => 'warning',
                        DealStatus::Negotiating, DealStatus::Agreed => 'info',
                        DealStatus::Completed => 'success',
                        DealStatus::Lost => 'danger',
                    }),
                TextColumn::make('agreed_price')
                    ->label(__('deals.deals.fields.agreed_price'))
                    ->placeholder('—'),
                TextColumn::make('snapshot_total_commission')
                    ->label(__('deals.deals.fields.total_commission'))
                    ->state(fn (Deal $record): string => (string) ($record->commission_snapshot['total_commission'] ?? '0.00')),
            ])
            ->recordActions([
                Action::make('transition')
                    ->label(__('deals.deals.actions.transition'))
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->visible(fn (Deal $record): bool => in_array($record->pipeline_status, [DealStatus::New, DealStatus::Negotiating, DealStatus::Agreed], true)
                        && (bool) Filament::auth()->user()?->can('update', $record))
                    ->schema([
                        Select::make('status')
                            ->label(__('deals.deals.fields.pipeline_status'))
                            ->options(fn (Deal $record): array => collect(DealStatus::cases())
                                ->filter(fn (DealStatus $s): bool => $s !== DealStatus::Completed && $record->pipeline_status->canTransitionTo($s))
                                ->mapWithKeys(fn (DealStatus $s): array => [$s->value => $s->label()])
                                ->all())
                            ->required(),
                        TextInput::make('agreed_price')
                            ->label(__('deals.deals.fields.agreed_price'))
                            ->numeric()
                            ->minValue(1)
                            ->default(fn (Deal $record): ?string => $record->agreed_price),
                        Textarea::make('lost_reason')
                            ->label(__('deals.deals.fields.lost_reason'))
                            ->rows(2),
                    ])
                    ->action(function (Deal $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(TransitionDealStatusAction::class)->execute(
                            $record,
                            new TransitionDealStatusData(
                                status: DealStatus::from((string) $data['status']),
                                expectedVersion: $record->version,
                                agreedPrice: filled($data['agreed_price'] ?? null) ? number_format((float) $data['agreed_price'], 2, '.', '') : null,
                                lostReason: isset($data['lost_reason']) ? (string) $data['lost_reason'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('deals.deals.actions.transitioned_notice'))->success()->send();
                    }),
                Action::make('complete')
                    ->label(__('deals.deals.actions.complete'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Deal $record): bool => $record->pipeline_status === DealStatus::Agreed
                        && (bool) Filament::auth()->user()?->can('update', $record))
                    ->schema([
                        TextInput::make('agreed_price')
                            ->label(__('deals.deals.fields.agreed_price'))
                            ->numeric()
                            ->minValue(1)
                            ->default(fn (Deal $record): ?string => $record->agreed_price),
                        Textarea::make('notes')
                            ->label(__('deals.deals.fields.notes'))
                            ->rows(2),
                    ])
                    ->action(function (Deal $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(CompleteDealAction::class)->execute(
                            $record,
                            new CompleteDealData(
                                expectedVersion: $record->version,
                                agreedPrice: filled($data['agreed_price'] ?? null) ? number_format((float) $data['agreed_price'], 2, '.', '') : null,
                                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('deals.deals.actions.completed_notice'))->success()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ReservationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeals::route('/'),
            'create' => CreateDeal::route('/create'),
        ];
    }
}
