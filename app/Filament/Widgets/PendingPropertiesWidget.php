<?php

namespace App\Filament\Widgets;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Property;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingPropertiesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', Property::class);
    }

    public function table(Table $table): Table
    {
        $user = Filament::auth()->user();
        assert($user instanceof User);

        return $table
            ->heading(__('dashboard.pending_properties.heading'))
            ->emptyStateHeading(__('dashboard.pending_properties.empty'))
            ->query(
                Property::query()
                    ->visibleTo($user)
                    ->with('location:id,name_ar')
                    ->where(function (Builder $query): void {
                        $query->where('review_status', ReviewStatus::Pending->value)
                            ->orWhere('availability_status', AvailabilityStatus::PendingVerification->value);
                    })
                    ->latest('id')
                    ->limit(6),
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('code')
                    ->label(__('properties.properties.fields.code'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('title_ar')
                    ->label(__('properties.properties.fields.title_ar'))
                    ->limit(28),
                TextColumn::make('review_status')
                    ->label(__('properties.properties.fields.review_status'))
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label())
                    ->color(fn (ReviewStatus $state): string => match ($state) {
                        ReviewStatus::Approved => 'success',
                        ReviewStatus::Rejected => 'danger',
                        ReviewStatus::Pending => 'warning',
                    }),
            ])
            ->recordActions([
                Action::make('review')
                    ->label(__('dashboard.pending_properties.review'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Property $record): string => PropertyResource::getUrl('edit', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('view_all')
                    ->label(__('dashboard.pending_properties.view_all'))
                    ->url(PropertyResource::getUrl('index')),
            ]);
    }
}
