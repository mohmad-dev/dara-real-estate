<?php

namespace App\Filament\Resources\Properties;

use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Project;
use App\Domains\Properties\Models\Property;
use App\Domains\Properties\Queries\DuplicatePropertyDetector;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\RelationManagers\ListingsRelationManager;
use App\Filament\Resources\Properties\RelationManagers\MediaRelationManager;
use App\Filament\Resources\Properties\RelationManagers\VerificationsRelationManager;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.inventory');
    }

    public static function getModelLabel(): string
    {
        return __('properties.properties.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('properties.properties.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $actor = Filament::auth()->user();
        if (! $actor instanceof User) {
            return null;
        }

        $count = app()->runningUnitTests()
            ? Property::query()->visibleTo($actor)->where('review_status', ReviewStatus::Pending->value)->count()
            : Cache::remember(
                'filament:badge:pending_properties:'.$actor->getKey(),
                60,
                static fn (): int => Property::query()->visibleTo($actor)->where('review_status', ReviewStatus::Pending->value)->count(),
            );

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * @return Builder<Property>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Property> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('version')->default(1),
            Callout::make(__('properties.properties.duplicate_warning.heading'))
                ->warning()
                ->visible(fn (?Property $record): bool => $record !== null && app(DuplicatePropertyDetector::class)->execute($record) !== [])
                ->description(function (?Property $record): string {
                    if ($record === null) {
                        return '';
                    }

                    $candidates = app(DuplicatePropertyDetector::class)->execute($record, 3);
                    $summary = array_map(
                        static fn ($candidate): string => __('properties.properties.duplicate_warning.item', [
                            'code' => $candidate->code,
                            'score' => $candidate->confidenceScore,
                            'area' => number_format((float) $candidate->areaSqm, 0),
                        ]),
                        $candidates,
                    );

                    return implode(' | ', $summary);
                })
                ->columnSpanFull(),
            Section::make(__('properties.properties.sections.identity'))
                ->columns(2)
                ->schema([
                    Select::make('source_type')
                        ->label(__('properties.properties.fields.source_type'))
                        ->options(PropertySourceType::options())
                        ->required(),
                    Select::make('assigned_agent_id')
                        ->label(__('properties.properties.fields.assigned_agent'))
                        ->options(fn (): array => User::query()->pluck('name', 'id')->all())
                        ->searchable(),
                    Select::make('owner_id')
                        ->label(__('properties.properties.fields.owner'))
                        ->options(fn (): array => Owner::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                    Select::make('external_broker_id')
                        ->label(__('properties.properties.fields.external_broker'))
                        ->options(fn (): array => ExternalBroker::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                    Select::make('project_id')
                        ->label(__('properties.properties.fields.project'))
                        ->options(fn (): array => Project::query()->active()->pluck('name_ar', 'id')->all())
                        ->searchable(),
                    TextInput::make('listing_agreement_ref')
                        ->label(__('properties.properties.fields.listing_agreement_ref'))
                        ->maxLength(120),
                ]),
            Section::make(__('properties.properties.sections.specs'))
                ->columns(2)
                ->schema([
                    TextInput::make('title_ar')
                        ->label(__('properties.properties.fields.title_ar'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('location_id')
                        ->label(__('properties.properties.fields.location'))
                        ->options(fn (): array => Location::query()->active()->pluck('name_ar', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('category')
                        ->label(__('properties.properties.fields.category'))
                        ->options(PropertyCategory::options())
                        ->required(),
                    TextInput::make('area_sqm')
                        ->label(__('properties.properties.fields.area_sqm'))
                        ->numeric()
                        ->required(),
                    Select::make('finishing_status')
                        ->label(__('properties.properties.fields.finishing_status'))
                        ->options(FinishingStatus::options())
                        ->required(),
                    TextInput::make('rooms_count')
                        ->label(__('properties.properties.fields.rooms_count'))
                        ->numeric(),
                    TextInput::make('bathrooms_count')
                        ->label(__('properties.properties.fields.bathrooms_count'))
                        ->numeric(),
                    TextInput::make('floor_number')
                        ->label(__('properties.properties.fields.floor_number'))
                        ->numeric(),
                    TextInput::make('total_floors')
                        ->label(__('properties.properties.fields.total_floors'))
                        ->numeric(),
                    Textarea::make('address_details_ar')
                        ->label(__('properties.properties.fields.address_details_ar'))
                        ->columnSpanFull(),
                    TextInput::make('latitude')
                        ->label(__('properties.properties.fields.latitude'))
                        ->numeric()
                        ->minValue(28.0)
                        ->maxValue(30.0)
                        ->step('any'),
                    TextInput::make('longitude')
                        ->label(__('properties.properties.fields.longitude'))
                        ->numeric()
                        ->minValue(30.0)
                        ->maxValue(32.0)
                        ->step('any'),
                    View::make('filament.forms.components.property-location-picker')
                        ->columnSpanFull(),
                    Textarea::make('description_ar')
                        ->label(__('properties.properties.fields.description_ar'))
                        ->columnSpanFull(),
                ]),
            Section::make(__('properties.properties.sections.tenancy'))
                ->columns(2)
                ->schema([
                    Toggle::make('owner_authorizes_sale_while_rented')
                        ->label(__('properties.properties.fields.owner_authorizes_sale_while_rented')),
                    Toggle::make('tenant_vacates_on_sale')
                        ->label(__('properties.properties.fields.tenant_vacates_on_sale')),
                    DatePicker::make('lease_end_date')
                        ->label(__('properties.properties.fields.lease_end_date')),
                    TextInput::make('current_monthly_rent')
                        ->label(__('properties.properties.fields.current_monthly_rent'))
                        ->numeric(),
                    Textarea::make('lease_terms_summary')
                        ->label(__('properties.properties.fields.lease_terms_summary'))
                        ->columnSpanFull(),
                    Textarea::make('internal_notes')
                        ->label(__('properties.properties.fields.internal_notes'))
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('properties.properties.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title_ar')
                    ->label(__('properties.properties.fields.title_ar'))
                    ->searchable()
                    ->limit(40),
                TextColumn::make('location.name_ar')
                    ->label(__('properties.properties.fields.location'))
                    ->sortable(),
                TextColumn::make('category')
                    ->label(__('properties.properties.fields.category'))
                    ->formatStateUsing(fn (PropertyCategory $state): string => $state->label()),
                TextColumn::make('review_status')
                    ->label(__('properties.properties.fields.review_status'))
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label())
                    ->color(fn (ReviewStatus $state): string => match ($state) {
                        ReviewStatus::Approved => 'success',
                        ReviewStatus::Rejected => 'danger',
                        ReviewStatus::Pending => 'warning',
                    }),
                TextColumn::make('availability_status')
                    ->label(__('properties.properties.fields.availability_status'))
                    ->badge()
                    ->formatStateUsing(fn (AvailabilityStatus $state): string => $state->label())
                    ->color(fn (AvailabilityStatus $state): string => match ($state) {
                        AvailabilityStatus::Available => 'success',
                        AvailabilityStatus::Reserved, AvailabilityStatus::PendingVerification => 'warning',
                        AvailabilityStatus::Sold, AvailabilityStatus::Rented => 'gray',
                    }),
                IconColumn::make('needs_verification')
                    ->label(__('properties.properties.fields.needs_verification'))
                    ->state(fn (Property $record): bool => $record->needsVerification())
                    ->boolean(),
                TextColumn::make('last_verified_at')
                    ->label(__('properties.properties.fields.last_verified_at'))
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('check_duplicates')
                    ->label(__('properties.properties.actions.check_duplicates'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('warning')
                    ->visible(fn (Property $record): bool => (bool) Filament::auth()->user()?->can('view', $record))
                    ->action(function (Property $record): void {
                        $candidates = app(DuplicatePropertyDetector::class)->execute($record, 3);
                        if ($candidates === []) {
                            Notification::make()
                                ->title(__('properties.properties.duplicate_warning.none'))
                                ->success()
                                ->send();

                            return;
                        }

                        $codes = implode('، ', array_map(static fn ($c): string => $c->code.' ('.$c->confidenceScore.'%)', $candidates));
                        Notification::make()
                            ->title(__('properties.properties.duplicate_warning.heading'))
                            ->body($codes)
                            ->warning()
                            ->send();
                    }),
                Action::make('approve')
                    ->label(__('properties.properties.actions.approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Property $record): bool => $record->review_status === ReviewStatus::Pending
                        && (bool) Filament::auth()->user()?->can('approve', $record))
                    ->action(function (Property $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(ReviewPropertyAction::class)->execute(
                            $record,
                            new ReviewPropertyData(ReviewStatus::Approved),
                            $actor,
                        );

                        Notification::make()->title(__('properties.properties.messages.approved'))->success()->send();
                    }),
                Action::make('verify')
                    ->label(__('properties.properties.actions.verify'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('info')
                    ->schema([
                        Select::make('resulting_status')
                            ->label(__('properties.properties.fields.availability_status'))
                            ->options([
                                AvailabilityStatus::Available->value => AvailabilityStatus::Available->label(),
                                AvailabilityStatus::Sold->value => AvailabilityStatus::Sold->label(),
                                AvailabilityStatus::Rented->value => AvailabilityStatus::Rented->label(),
                            ])
                            ->default(AvailabilityStatus::Available->value)
                            ->required(),
                        Select::make('method')
                            ->label(__('properties.properties.fields.verification_method'))
                            ->options(VerificationMethod::options())
                            ->default(VerificationMethod::OwnerCall->value)
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('properties.properties.fields.verification_notes')),
                    ])
                    ->visible(fn (Property $record): bool => (bool) Filament::auth()->user()?->can('verify', $record))
                    ->action(function (Property $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(VerifyPropertyAvailabilityAction::class)->execute(
                            $record,
                            new VerifyPropertyData(
                                resultingStatus: AvailabilityStatus::from((string) $data['resulting_status']),
                                triggerType: VerificationTrigger::ManualCheck,
                                method: VerificationMethod::from((string) $data['method']),
                                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('properties.properties.messages.verified'))->success()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MediaRelationManager::class,
            ListingsRelationManager::class,
            VerificationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProperties::route('/'),
            'create' => CreateProperty::route('/create'),
            'edit' => EditProperty::route('/{record}/edit'),
        ];
    }
}
