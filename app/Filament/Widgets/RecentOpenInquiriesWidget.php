<?php

namespace App\Filament\Widgets;

use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\Inquiry;
use App\Filament\Resources\Customers\InquiryResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOpenInquiriesWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', Inquiry::class);
    }

    public function table(Table $table): Table
    {
        $user = Filament::auth()->user();
        assert($user instanceof User);

        return $table
            ->heading(__('dashboard.open_inquiries.heading'))
            ->emptyStateHeading(__('dashboard.open_inquiries.empty'))
            ->query(
                Inquiry::query()
                    ->visibleTo($user)
                    ->whereIn('status', [
                        InquiryStatus::New->value,
                        InquiryStatus::Assigned->value,
                        InquiryStatus::Contacted->value,
                    ])
                    ->latest('id')
                    ->limit(6),
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('customer_name')
                    ->label(__('customers.inquiries.fields.customer_name'))
                    ->limit(24),
                TextColumn::make('type')
                    ->label(__('customers.inquiries.fields.inquiry_type'))
                    ->badge()
                    ->formatStateUsing(fn (InquiryType $state): string => $state->label()),
                TextColumn::make('status')
                    ->label(__('customers.inquiries.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (InquiryStatus $state): string => $state->label())
                    ->color(fn (InquiryStatus $state): string => match ($state) {
                        InquiryStatus::New => 'danger',
                        InquiryStatus::Assigned, InquiryStatus::Contacted => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('created_at')
                    ->label(__('dashboard.open_inquiries.created_at'))
                    ->since(),
            ])
            ->headerActions([
                Action::make('view_all')
                    ->label(__('dashboard.open_inquiries.view_all'))
                    ->url(InquiryResource::getUrl('index')),
            ]);
    }
}
