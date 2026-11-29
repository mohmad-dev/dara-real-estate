<?php

namespace App\Filament\Resources\Owners;

use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Actions\ReviewOwnerRequestAction;
use App\Domains\Properties\Data\ReviewOwnerRequestData;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Owners\Pages\ListOwnerRequests;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class OwnerRequestResource extends Resource
{
    protected static ?string $model = OwnerRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.owners');
    }

    public static function getModelLabel(): string
    {
        return __('owners.owner_requests.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('owners.owner_requests.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $actor = Filament::auth()->user();
        if (! $actor instanceof User) {
            return null;
        }

        $count = app()->runningUnitTests()
            ? OwnerRequest::query()->visibleTo($actor)->where('status', OwnerRequestStatus::Pending->value)->count()
            : Cache::remember(
                'filament:badge:pending_owner_requests:'.$actor->getKey(),
                60,
                static fn (): int => OwnerRequest::query()->visibleTo($actor)->where('status', OwnerRequestStatus::Pending->value)->count(),
            );

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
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
     * @return Builder<OwnerRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<OwnerRequest> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tracking_code')
                    ->label(__('owners.owner_requests.fields.tracking_code'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('owner.name')
                    ->label(__('owners.owner_requests.fields.owner'))
                    ->searchable(),
                TextColumn::make('property_code')
                    ->label(__('owners.owner_requests.fields.property_code'))
                    ->state(function (OwnerRequest $record): string {
                        $code = Property::query()->whereKey($record->property_id)->value('code');

                        return is_string($code) ? $code : "#{$record->property_id}";
                    }),
                TextColumn::make('request_type')
                    ->label(__('owners.owner_requests.fields.request_type'))
                    ->badge()
                    ->formatStateUsing(fn (OwnerRequestType $state): string => $state->label()),
                TextColumn::make('status')
                    ->label(__('owners.owner_requests.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (OwnerRequestStatus $state): string => $state->label())
                    ->color(fn (OwnerRequestStatus $state): string => match ($state) {
                        OwnerRequestStatus::Approved => 'success',
                        OwnerRequestStatus::Rejected => 'danger',
                        OwnerRequestStatus::Pending => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label(__('owners.owner_requests.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('reviewedBy.name')
                    ->label(__('owners.owner_requests.fields.reviewed_by'))
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('owners.owner_requests.actions.approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (OwnerRequest $record): bool => $record->status === OwnerRequestStatus::Pending
                        && (bool) Filament::auth()->user()?->can('review', $record))
                    ->schema([
                        Toggle::make('publish_listing_on_approval')
                            ->label(__('owners.owner_requests.fields.publish_listing_on_approval'))
                            ->default(false)
                            ->visible(fn (OwnerRequest $record): bool => $record->request_type === OwnerRequestType::NewSubmission),
                        Textarea::make('review_notes')
                            ->label(__('owners.owner_requests.fields.review_notes'))
                            ->rows(3),
                    ])
                    ->action(function (OwnerRequest $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(ReviewOwnerRequestAction::class)->execute(
                            $record,
                            new ReviewOwnerRequestData(
                                approved: true,
                                reviewNotes: isset($data['review_notes']) ? (string) $data['review_notes'] : null,
                                publishListingOnApproval: (bool) ($data['publish_listing_on_approval'] ?? false),
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('owners.owner_requests.actions.approved_notice'))
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label(__('owners.owner_requests.actions.reject'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (OwnerRequest $record): bool => $record->status === OwnerRequestStatus::Pending
                        && (bool) Filament::auth()->user()?->can('review', $record))
                    ->schema([
                        Textarea::make('review_notes')
                            ->label(__('owners.owner_requests.fields.review_notes'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (OwnerRequest $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(ReviewOwnerRequestAction::class)->execute(
                            $record,
                            new ReviewOwnerRequestData(
                                approved: false,
                                reviewNotes: (string) $data['review_notes'],
                            ),
                            $actor,
                        );

                        Notification::make()
                            ->title(__('owners.owner_requests.actions.rejected_notice'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwnerRequests::route('/'),
        ];
    }
}
