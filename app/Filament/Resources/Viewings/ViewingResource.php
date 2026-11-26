<?php

namespace App\Filament\Resources\Viewings;

use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Viewings\Actions\RescheduleViewingAction;
use App\Domains\Viewings\Actions\UpdateViewingStatusAction;
use App\Domains\Viewings\Data\RescheduleViewingData;
use App\Domains\Viewings\Data\UpdateViewingStatusData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Filament\Resources\Viewings\Pages\CreateViewing;
use App\Filament\Resources\Viewings\Pages\ListViewings;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class ViewingResource extends Resource
{
    protected static ?string $model = Viewing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('viewings.viewings.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('viewings.viewings.plural');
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
     * @return Builder<Viewing>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Viewing> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('viewings.viewings.sections.details'))
                ->columns(2)
                ->schema([
                    Select::make('property_id')
                        ->label(__('viewings.viewings.fields.property'))
                        ->options(fn (): array => Property::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->live()
                        ->searchable()
                        ->required(),
                    Select::make('listing_id')
                        ->label(__('viewings.viewings.fields.listing'))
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
                        }),
                    Select::make('customer_id')
                        ->label(__('viewings.viewings.fields.customer'))
                        ->options(function (): array {
                            $actor = Filament::auth()->user();

                            return $actor instanceof User
                                ? Customer::query()->visibleTo($actor)->orderByDesc('id')->pluck('name', 'id')->all()
                                : [];
                        })
                        ->live()
                        ->searchable()
                        ->required(),
                    Select::make('inquiry_id')
                        ->label(__('viewings.viewings.fields.inquiry'))
                        ->options(function (Get $get): array {
                            $customerId = $get('customer_id');
                            if (! is_numeric($customerId)) {
                                return [];
                            }

                            return Inquiry::query()
                                ->where('customer_id', (int) $customerId)
                                ->pluck('inquiry_type', 'id')
                                ->all();
                        }),
                    Select::make('agent_id')
                        ->label(__('viewings.viewings.fields.agent'))
                        ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => Filament::auth()->id() !== null ? (int) Filament::auth()->id() : null)
                        ->searchable(),
                    DateTimePicker::make('scheduled_at')
                        ->label(__('viewings.viewings.fields.scheduled_at'))
                        ->required(),
                    Textarea::make('agent_notes')
                        ->label(__('viewings.viewings.fields.agent_notes'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_at', 'desc')
            ->columns([
                TextColumn::make('property.code')
                    ->label(__('viewings.viewings.fields.property'))
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('viewings.viewings.fields.customer'))
                    ->searchable(),
                TextColumn::make('agent.name')
                    ->label(__('viewings.viewings.fields.agent')),
                TextColumn::make('scheduled_at')
                    ->label(__('viewings.viewings.fields.scheduled_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('viewings.viewings.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ViewingStatus $state): string => $state->label())
                    ->color(fn (ViewingStatus $state): string => match ($state) {
                        ViewingStatus::Scheduled => 'warning',
                        ViewingStatus::Confirmed => 'info',
                        ViewingStatus::Completed => 'success',
                        ViewingStatus::Cancelled, ViewingStatus::NoShow => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('reschedule')
                    ->label(__('viewings.viewings.actions.reschedule'))
                    ->icon(Heroicon::OutlinedClock)
                    ->visible(fn (Viewing $record): bool => in_array($record->status, [ViewingStatus::Scheduled, ViewingStatus::Confirmed], true)
                        && (bool) Filament::auth()->user()?->can('update', $record))
                    ->schema([
                        DateTimePicker::make('new_scheduled_at')
                            ->label(__('viewings.viewings.fields.scheduled_at'))
                            ->required(),
                        Textarea::make('agent_notes')
                            ->label(__('viewings.viewings.fields.agent_notes'))
                            ->rows(2),
                    ])
                    ->action(function (Viewing $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(RescheduleViewingAction::class)->execute(
                            $record,
                            new RescheduleViewingData(
                                newScheduledAt: CarbonImmutable::parse((string) $data['new_scheduled_at']),
                                agentNotes: isset($data['agent_notes']) ? (string) $data['agent_notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('viewings.viewings.actions.rescheduled_notice'))->success()->send();
                    }),
                Action::make('update_status')
                    ->label(__('viewings.viewings.actions.update_status'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (Viewing $record): bool => in_array($record->status, [ViewingStatus::Scheduled, ViewingStatus::Confirmed], true)
                        && (bool) Filament::auth()->user()?->can('update', $record))
                    ->schema([
                        Select::make('status')
                            ->label(__('viewings.viewings.fields.status'))
                            ->options(fn (Viewing $record): array => collect(ViewingStatus::cases())
                                ->filter(fn (ViewingStatus $status): bool => $record->status->canTransitionTo($status))
                                ->mapWithKeys(fn (ViewingStatus $status): array => [$status->value => $status->label()])
                                ->all())
                            ->required(),
                        Textarea::make('customer_feedback')
                            ->label(__('viewings.viewings.fields.customer_feedback'))
                            ->rows(2),
                        Textarea::make('agent_notes')
                            ->label(__('viewings.viewings.fields.agent_notes'))
                            ->rows(2),
                    ])
                    ->action(function (Viewing $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(UpdateViewingStatusAction::class)->execute(
                            $record,
                            new UpdateViewingStatusData(
                                status: ViewingStatus::from((string) $data['status']),
                                customerFeedback: isset($data['customer_feedback']) ? (string) $data['customer_feedback'] : null,
                                agentNotes: isset($data['agent_notes']) ? (string) $data['agent_notes'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()->title(__('viewings.viewings.actions.status_updated_notice'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListViewings::route('/'),
            'create' => CreateViewing::route('/create'),
        ];
    }
}
