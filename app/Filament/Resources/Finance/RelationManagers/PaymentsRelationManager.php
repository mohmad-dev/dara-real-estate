<?php

namespace App\Filament\Resources\Finance\RelationManagers;

use App\Domains\Finance\Enums\PaymentMethod;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('finance.payments.title');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('amount')
                ->label(__('finance.payments.amount')),
            TextColumn::make('payment_method')
                ->label(__('finance.payments.payment_method'))
                ->badge()
                ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
            TextColumn::make('reference_number')
                ->label(__('finance.payments.reference_number'))
                ->placeholder('—'),
            TextColumn::make('paid_at')
                ->label(__('finance.payments.paid_at'))
                ->dateTime(),
            TextColumn::make('recordedBy.name')
                ->label(__('finance.payments.recorded_by')),
        ]);
    }
}
