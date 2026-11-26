<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InquiriesRelationManager extends RelationManager
{
    protected static string $relationship = 'inquiries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.inquiries.plural');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('inquiry_type')
                ->label(__('customers.inquiries.fields.inquiry_type'))
                ->badge()
                ->formatStateUsing(fn (InquiryType $state): string => $state->label()),
            TextColumn::make('property.code')
                ->label(__('customers.inquiries.fields.property'))
                ->placeholder('—'),
            TextColumn::make('status')
                ->label(__('customers.inquiries.fields.status'))
                ->badge()
                ->formatStateUsing(fn (InquiryStatus $state): string => $state->label()),
            TextColumn::make('preferred_date')
                ->label(__('customers.inquiries.fields.preferred_date'))
                ->date()
                ->placeholder('—'),
            TextColumn::make('created_at')
                ->label(__('customers.inquiries.fields.created_at'))
                ->dateTime(),
        ]);
    }
}
