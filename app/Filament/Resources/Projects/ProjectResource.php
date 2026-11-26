<?php

namespace App\Filament\Resources\Projects;

use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Project;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.inventory');
    }

    public static function getModelLabel(): string
    {
        return __('properties.projects.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('properties.projects.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('location_id')
                ->label(__('properties.projects.fields.location'))
                ->options(fn (): array => Location::query()->active()->pluck('name_ar', 'id')->all())
                ->searchable()
                ->required(),
            TextInput::make('name_ar')
                ->label(__('properties.projects.fields.name_ar'))
                ->required()
                ->maxLength(200),
            TextInput::make('developer_name')
                ->label(__('properties.projects.fields.developer_name'))
                ->maxLength(200),
            TextInput::make('delivery_year')
                ->label(__('properties.projects.fields.delivery_year'))
                ->numeric()
                ->minValue(2000)
                ->maxValue(2100),
            Textarea::make('description_ar')
                ->label(__('properties.projects.fields.description_ar'))
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label(__('properties.projects.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('properties.projects.fields.name_ar'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location.name_ar')
                    ->label(__('properties.projects.fields.location'))
                    ->sortable(),
                TextColumn::make('developer_name')
                    ->label(__('properties.projects.fields.developer_name'))
                    ->placeholder('—'),
                TextColumn::make('delivery_year')
                    ->label(__('properties.projects.fields.delivery_year'))
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label(__('properties.projects.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
