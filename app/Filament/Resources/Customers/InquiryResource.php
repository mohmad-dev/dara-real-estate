<?php

namespace App\Filament\Resources\Customers;

use App\Domains\Customers\Actions\UpdateInquiryStatusAction;
use App\Domains\Customers\Data\UpdateInquiryStatusData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Customers\Pages\CreateInquiry;
use App\Filament\Resources\Customers\Pages\ListInquiries;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.crm');
    }

    public static function getModelLabel(): string
    {
        return __('customers.inquiries.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers.inquiries.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $actor = Filament::auth()->user();
        if (! $actor instanceof User) {
            return null;
        }

        $openStatuses = [
            InquiryStatus::New->value,
            InquiryStatus::Assigned->value,
            InquiryStatus::Contacted->value,
        ];

        $count = app()->runningUnitTests()
            ? Inquiry::query()->visibleTo($actor)->whereIn('status', $openStatuses)->count()
            : Cache::remember(
                'filament:badge:open_inquiries:'.$actor->getKey(),
                60,
                static fn (): int => Inquiry::query()->visibleTo($actor)->whereIn('status', $openStatuses)->count(),
            );

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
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
     * @return Builder<Inquiry>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<Inquiry> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('customers.inquiries.sections.customer'))
                ->columns(2)
                ->schema([
                    TextInput::make('customer_name')
                        ->label(__('customers.inquiries.fields.customer_name'))
                        ->required()
                        ->maxLength(200),
                    TextInput::make('customer_phone')
                        ->label(__('customers.inquiries.fields.customer_phone'))
                        ->tel()
                        ->required(),
                    Select::make('preferred_contact_channel')
                        ->label(__('customers.customers.fields.preferred_contact_channel'))
                        ->options(ContactChannel::options())
                        ->default(ContactChannel::Phone->value)
                        ->required(),
                    Toggle::make('contact_consent_granted')
                        ->label(__('customers.inquiries.fields.contact_consent'))
                        ->default(true),
                    Toggle::make('marketing_consent_granted')
                        ->label(__('customers.inquiries.fields.marketing_consent'))
                        ->default(false),
                ]),
            Section::make(__('customers.inquiries.sections.details'))
                ->columns(2)
                ->schema([
                    Select::make('inquiry_type')
                        ->label(__('customers.inquiries.fields.inquiry_type'))
                        ->options(InquiryType::options())
                        ->default(InquiryType::General->value)
                        ->required(),
                    Select::make('property_id')
                        ->label(__('customers.inquiries.fields.property'))
                        ->options(fn (): array => Property::query()->orderByDesc('id')->pluck('code', 'id')->all())
                        ->searchable(),
                    DatePicker::make('preferred_date')
                        ->label(__('customers.inquiries.fields.preferred_date')),
                    Textarea::make('message')
                        ->label(__('customers.inquiries.fields.message'))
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
                TextColumn::make('customer.name')
                    ->label(__('customers.inquiries.fields.customer_name'))
                    ->searchable(),
                TextColumn::make('customer_masked_phone')
                    ->label(__('customers.inquiries.fields.masked_phone'))
                    ->state(fn (Inquiry $record): string => $record->customer?->maskedPhone() ?? '—'),
                TextColumn::make('property.code')
                    ->label(__('customers.inquiries.fields.property'))
                    ->placeholder('—'),
                TextColumn::make('inquiry_type')
                    ->label(__('customers.inquiries.fields.inquiry_type'))
                    ->badge()
                    ->formatStateUsing(fn (InquiryType $state): string => $state->label()),
                TextColumn::make('status')
                    ->label(__('customers.inquiries.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (InquiryStatus $state): string => $state->label())
                    ->color(fn (InquiryStatus $state): string => match ($state) {
                        InquiryStatus::New => 'warning',
                        InquiryStatus::Assigned, InquiryStatus::Contacted => 'info',
                        InquiryStatus::ConvertedToViewing => 'success',
                        InquiryStatus::Closed => 'gray',
                    }),
                TextColumn::make('assignedAgent.name')
                    ->label(__('customers.inquiries.fields.assigned_agent'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('customers.inquiries.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('update_status')
                    ->label(__('customers.inquiries.actions.update_status'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Inquiry $record): bool => $record->status !== InquiryStatus::Closed
                        && (bool) Filament::auth()->user()?->can('update', $record))
                    ->schema([
                        Select::make('status')
                            ->label(__('customers.inquiries.fields.status'))
                            ->options(fn (Inquiry $record): array => collect(InquiryStatus::cases())
                                ->filter(fn (InquiryStatus $status): bool => $status === $record->status || $record->status->canTransitionTo($status))
                                ->mapWithKeys(fn (InquiryStatus $status): array => [$status->value => $status->label()])
                                ->all())
                            ->default(fn (Inquiry $record): string => $record->status->value)
                            ->required(),
                        Select::make('assigned_agent_id')
                            ->label(__('customers.inquiries.fields.assigned_agent'))
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn (Inquiry $record): ?int => $record->assigned_agent_id)
                            ->visible(fn (Inquiry $record): bool => (bool) Filament::auth()->user()?->can('assign', $record))
                            ->searchable(),
                        Textarea::make('closed_reason')
                            ->label(__('customers.inquiries.fields.closed_reason'))
                            ->rows(2),
                    ])
                    ->action(function (Inquiry $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(UpdateInquiryStatusAction::class)->execute(
                            $record,
                            new UpdateInquiryStatusData(
                                status: InquiryStatus::from((string) $data['status']),
                                assignedAgentId: isset($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
                                closedReason: isset($data['closed_reason']) ? (string) $data['closed_reason'] : null,
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('customers.inquiries.actions.status_updated'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInquiries::route('/'),
            'create' => CreateInquiry::route('/create'),
        ];
    }
}
