<?php

namespace App\Filament\Resources\Customers;

use App\Domains\Customers\Actions\AssignCustomerAction;
use App\Domains\Customers\Actions\LogCustomerInteractionAction;
use App\Domains\Customers\Actions\RevealCustomerPhoneAction;
use App\Domains\Customers\Data\AssignCustomerData;
use App\Domains\Customers\Data\LogCustomerInteractionData;
use App\Domains\Customers\Data\RevealCustomerPhoneData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Exceptions\PhoneRevealRateLimitExceededException;
use App\Domains\Customers\Models\Customer;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Models\Location;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\RelationManagers\InquiriesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InteractionsRelationManager;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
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
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.crm');
    }

    public static function getModelLabel(): string
    {
        return __('customers.customers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers.customers.plural');
    }

    /**
     * @return Builder<Customer>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Customer> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('customers.customers.sections.identity'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('customers.customers.fields.name'))
                        ->required()
                        ->maxLength(200),
                    TextInput::make('phone')
                        ->label(__('customers.customers.fields.phone'))
                        ->tel()
                        ->required(fn (?Customer $record): bool => $record === null)
                        ->visible(fn (?Customer $record): bool => $record === null
                            || (bool) Filament::auth()->user()?->can('revealPhone', $record)),
                    Select::make('preferred_contact_channel')
                        ->label(__('customers.customers.fields.preferred_contact_channel'))
                        ->options(ContactChannel::options())
                        ->default(ContactChannel::Phone->value)
                        ->required(),
                    Select::make('source')
                        ->label(__('customers.customers.fields.source'))
                        ->options(CustomerSource::options())
                        ->default(CustomerSource::WalkIn->value)
                        ->required(),
                ]),
            Section::make(__('customers.customers.sections.preferences'))
                ->columns(2)
                ->schema([
                    TextInput::make('budget_min')
                        ->label(__('customers.customers.fields.budget_min'))
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('budget_max')
                        ->label(__('customers.customers.fields.budget_max'))
                        ->numeric()
                        ->minValue(0),
                    Select::make('preferred_location_ids')
                        ->label(__('customers.customers.fields.preferred_locations'))
                        ->options(fn (): array => Location::query()->where('is_active', true)->orderBy('name_ar')->pluck('name_ar', 'id')->all())
                        ->multiple()
                        ->searchable(),
                    Select::make('desired_categories')
                        ->label(__('customers.customers.fields.desired_categories'))
                        ->options(PropertyCategory::options())
                        ->multiple(),
                    Textarea::make('requirements_notes')
                        ->label(__('customers.customers.fields.requirements_notes'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
            Section::make(__('customers.customers.sections.pipeline'))
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->label(__('customers.customers.fields.status'))
                        ->options(CustomerStatus::options())
                        ->default(CustomerStatus::New->value)
                        ->required(),
                    Select::make('assigned_agent_id')
                        ->label(__('customers.customers.fields.assigned_agent'))
                        ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->visible(fn (): bool => (bool) Filament::auth()->user()?->can('assign', Customer::class)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('customers.customers.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('masked_phone')
                    ->label(__('customers.customers.fields.masked_phone'))
                    ->state(fn (Customer $record): string => $record->maskedPhone()),
                TextColumn::make('status')
                    ->label(__('customers.customers.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (CustomerStatus $state): string => $state->label()),
                TextColumn::make('source')
                    ->label(__('customers.customers.fields.source'))
                    ->formatStateUsing(fn (CustomerSource $state): string => $state->label()),
                TextColumn::make('assignedAgent.name')
                    ->label(__('customers.customers.fields.assigned_agent'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('customers.customers.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reveal_phone')
                    ->label(__('customers.customers.actions.reveal_phone'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->visible(fn (Customer $record): bool => (bool) Filament::auth()->user()?->can('revealPhone', $record))
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('customers.customers.fields.reveal_reason'))
                            ->required()
                            ->maxLength(250),
                    ])
                    ->action(function (Customer $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        try {
                            $phone = app(RevealCustomerPhoneAction::class)->execute(
                                $record,
                                new RevealCustomerPhoneData(
                                    reason: (string) $data['reason'],
                                    ipAddress: request()->ip(),
                                ),
                                $actor,
                            );
                        } catch (PhoneRevealRateLimitExceededException) {
                            Notification::make()
                                ->title(__('customers.customers.actions.rate_limit_exceeded'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title(__('customers.customers.actions.revealed_phone_title'))
                            ->body($phone)
                            ->info()
                            ->send();
                    }),
                Action::make('log_interaction')
                    ->label(__('customers.customers.actions.log_interaction'))
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->visible(fn (Customer $record): bool => (bool) Filament::auth()->user()?->can('logInteraction', $record))
                    ->schema([
                        Select::make('channel')
                            ->label(__('customers.interactions.fields.channel'))
                            ->options(InteractionChannel::options())
                            ->default(InteractionChannel::Call->value)
                            ->required(),
                        Textarea::make('summary')
                            ->label(__('customers.interactions.fields.summary'))
                            ->required()
                            ->rows(3),
                        DateTimePicker::make('next_follow_up_at')
                            ->label(__('customers.interactions.fields.next_follow_up_at')),
                    ])
                    ->action(function (Customer $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(LogCustomerInteractionAction::class)->execute(
                            new LogCustomerInteractionData(
                                customerId: $record->getKey(),
                                channel: InteractionChannel::from((string) $data['channel']),
                                summary: (string) $data['summary'],
                                nextFollowUpAt: filled($data['next_follow_up_at'] ?? null)
                                    ? CarbonImmutable::parse((string) $data['next_follow_up_at'])
                                    : null,
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('customers.customers.actions.interaction_logged'))
                            ->success()
                            ->send();
                    }),
                Action::make('assign')
                    ->label(__('customers.customers.actions.assign'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (Customer $record): bool => (bool) Filament::auth()->user()?->can('assign', $record))
                    ->schema([
                        Select::make('assigned_agent_id')
                            ->label(__('customers.customers.fields.assigned_agent'))
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn (Customer $record): ?int => $record->assigned_agent_id)
                            ->searchable(),
                    ])
                    ->action(function (Customer $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(AssignCustomerAction::class)->execute(
                            $record,
                            new AssignCustomerData(
                                assignedAgentId: isset($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('customers.customers.actions.assigned_notice'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            InteractionsRelationManager::class,
            InquiriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
