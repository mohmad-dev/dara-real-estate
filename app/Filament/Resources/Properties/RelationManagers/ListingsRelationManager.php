<?php

namespace App\Filament\Resources\Properties\RelationManagers;

use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ListingsRelationManager extends RelationManager
{
    protected static string $relationship = 'listings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('properties.listings.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('version')->default(1),
            Select::make('offer_type')
                ->label(__('properties.listings.fields.offer_type'))
                ->options(OfferType::options())
                ->required(),
            TextInput::make('asking_price')
                ->label(__('properties.listings.fields.asking_price'))
                ->numeric()
                ->required(),
            Toggle::make('accepts_cash')
                ->label(__('properties.listings.fields.accepts_cash'))
                ->default(true),
            TextInput::make('cash_price')
                ->label(__('properties.listings.fields.cash_price'))
                ->numeric(),
            Toggle::make('accepts_installments')
                ->label(__('properties.listings.fields.accepts_installments'))
                ->default(false),
            Select::make('rent_period')
                ->label(__('properties.listings.fields.rent_period'))
                ->options(RentPeriod::options()),
            Toggle::make('is_negotiable')
                ->label(__('properties.listings.fields.is_negotiable')),
            Toggle::make('discloses_active_tenancy')
                ->label(__('properties.listings.fields.discloses_active_tenancy')),
            Textarea::make('tenancy_disclosure_summary')
                ->label(__('properties.listings.fields.tenancy_disclosure_summary'))
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('offer_type')
                    ->label(__('properties.listings.fields.offer_type'))
                    ->formatStateUsing(fn (OfferType $state): string => $state->label()),
                TextColumn::make('asking_price')
                    ->label(__('properties.listings.fields.asking_price'))
                    ->money('EGP'),
                IconColumn::make('accepts_installments')
                    ->label(__('properties.listings.fields.accepts_installments'))
                    ->boolean(),
                TextColumn::make('review_status')
                    ->label(__('properties.listings.fields.review_status'))
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label()),
                TextColumn::make('publication_status')
                    ->label(__('properties.listings.fields.publication_status'))
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state): string => $state->label()),
            ])
            ->headerActions([
                CreateAction::make()->using(function (array $data): Listing {
                    $actor = Filament::auth()->user();
                    $property = $this->getOwnerRecord();
                    assert($actor instanceof User && $property instanceof Property);

                    return app(SaveListingAction::class)->execute(
                        $property,
                        $this->makeSaveListingData($data),
                        $actor,
                    );
                }),
            ])
            ->recordActions([
                EditAction::make()->using(function (Listing $record, array $data): Listing {
                    $actor = Filament::auth()->user();
                    $property = $this->getOwnerRecord();
                    assert($actor instanceof User && $property instanceof Property);

                    return app(SaveListingAction::class)->execute(
                        $property,
                        $this->makeSaveListingData($data, (int) ($data['version'] ?? $record->version)),
                        $actor,
                        $record,
                    );
                }),
                Action::make('publish')
                    ->label(__('properties.listings.actions.publish'))
                    ->requiresConfirmation()
                    ->visible(fn (Listing $record): bool => $record->publication_status !== PublicationStatus::Published)
                    ->action(function (Listing $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(TransitionListingStatusAction::class)->execute(
                            $record,
                            new TransitionListingStatusData(PublicationStatus::Published, $record->version),
                            $actor,
                        );
                    }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeSaveListingData(array $data, ?int $expectedVersion = null): SaveListingData
    {
        return new SaveListingData(
            offerType: OfferType::from((string) $data['offer_type']),
            askingPrice: (string) $data['asking_price'],
            acceptsCash: (bool) ($data['accepts_cash'] ?? true),
            cashPrice: isset($data['cash_price']) ? (string) $data['cash_price'] : null,
            acceptsInstallments: (bool) ($data['accepts_installments'] ?? false),
            rentPeriod: isset($data['rent_period']) ? RentPeriod::from((string) $data['rent_period']) : null,
            isNegotiable: (bool) ($data['is_negotiable'] ?? false),
            disclosesActiveTenancy: (bool) ($data['discloses_active_tenancy'] ?? false),
            tenancyDisclosureSummary: isset($data['tenancy_disclosure_summary']) ? (string) $data['tenancy_disclosure_summary'] : null,
            expectedVersion: $expectedVersion,
        );
    }
}
