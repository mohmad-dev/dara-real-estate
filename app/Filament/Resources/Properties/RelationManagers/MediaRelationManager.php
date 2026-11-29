<?php

namespace App\Filament\Resources\Properties\RelationManagers;

use App\Domains\Properties\Actions\ApprovePropertyPhotoAction;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\DeletePropertyMediaAction;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('properties.media.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('preview')
                    ->label(__('properties.media.fields.preview'))
                    ->html()
                    ->state(static function (Media $record): string {
                        if ($record->collection_name !== AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS) {
                            return '—';
                        }

                        $url = e($record->getUrl('thumb'));

                        return "<img src=\"{$url}\" alt=\"\" class=\"h-12 w-12 rounded-lg object-cover border border-gray-200\" />";
                    }),
                TextColumn::make('file_name')
                    ->label(__('properties.media.fields.file_name'))
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('collection_name')
                    ->label(__('properties.media.fields.collection'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('properties.media.collections.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS => 'success',
                        AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('size')
                    ->label(__('properties.media.fields.size'))
                    ->formatStateUsing(static fn (int $state): string => $state >= 1048576
                        ? number_format($state / 1048576, 2).' MB'
                        : number_format($state / 1024, 0).' KB'),
                TextColumn::make('created_at')
                    ->label(__('properties.media.fields.created_at'))
                    ->dateTime(),
            ])
            ->headerActions([
                Action::make('upload_media')
                    ->label(__('properties.media.actions.upload'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('primary')
                    ->visible(function (): bool {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();

                        return $actor instanceof User
                            && $owner instanceof Property
                            && $actor->can('update', $owner);
                    })
                    ->schema(function (): array {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();
                        $options = [];

                        if ($actor instanceof User && $owner instanceof Property && $actor->can('approve', $owner)) {
                            $options[AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS] = __('properties.media.collections.public_photos');
                        }

                        $options[AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS] = __('properties.media.collections.pending_owner_photos');
                        $options[AttachPropertyMediaAction::COLLECTION_AGREEMENTS] = __('properties.media.collections.agreement_documents');

                        return [
                            Select::make('collection')
                                ->label(__('properties.media.fields.collection'))
                                ->options($options)
                                ->default(array_key_first($options))
                                ->required(),
                            FileUpload::make('files')
                                ->label(__('properties.media.fields.files'))
                                ->multiple()
                                ->maxFiles(10)
                                ->disk('local')
                                ->directory('tmp-property-media')
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                    'application/pdf',
                                ])
                                ->maxSize(10240)
                                ->required(),
                        ];
                    })
                    ->action(function (array $data): void {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();
                        assert($actor instanceof User && $owner instanceof Property);

                        $collection = (string) $data['collection'];
                        $files = is_array($data['files'] ?? null) ? $data['files'] : [];
                        $attachAction = app(AttachPropertyMediaAction::class);

                        foreach ($files as $relativePath) {
                            if (! is_string($relativePath) || $relativePath === '') {
                                continue;
                            }

                            $fullPath = Storage::disk('local')->path($relativePath);
                            if (is_file($fullPath)) {
                                $attachAction->execute($owner, $fullPath, $collection, $actor);
                                Storage::disk('local')->delete($relativePath);
                            }
                        }

                        Notification::make()
                            ->title(__('properties.media.messages.uploaded'))
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('approve_photo')
                    ->label(__('properties.media.actions.approve_photo'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(function (Media $record): bool {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();

                        return $actor instanceof User
                            && $owner instanceof Property
                            && $record->collection_name === AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS
                            && $actor->can('approve', $owner);
                    })
                    ->action(function (Media $record): void {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();
                        assert($actor instanceof User && $owner instanceof Property);

                        app(ApprovePropertyPhotoAction::class)->execute($owner, $record, $actor);

                        Notification::make()
                            ->title(__('properties.media.messages.approved'))
                            ->success()
                            ->send();
                    }),
                Action::make('download_private')
                    ->label(__('properties.media.actions.download_private'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('info')
                    ->visible(fn (Media $record): bool => $record->collection_name !== AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS)
                    ->url(function (Media $record): string {
                        $owner = $this->getOwnerRecord();
                        assert($owner instanceof Property);

                        return route('properties.private-media.download', [
                            'property' => $owner,
                            'media' => $record,
                        ]);
                    }, shouldOpenInNewTab: true),
                Action::make('delete_media')
                    ->label(__('properties.media.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (Media $record): bool {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();

                        if (! $actor instanceof User || ! $owner instanceof Property) {
                            return false;
                        }

                        return $record->collection_name === AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS
                            ? $actor->can('approve', $owner)
                            : $actor->can('update', $owner);
                    })
                    ->action(function (Media $record): void {
                        $actor = Filament::auth()->user();
                        $owner = $this->getOwnerRecord();
                        assert($actor instanceof User && $owner instanceof Property);

                        app(DeletePropertyMediaAction::class)->execute($owner, $record, $actor);

                        Notification::make()
                            ->title(__('properties.media.messages.deleted'))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
