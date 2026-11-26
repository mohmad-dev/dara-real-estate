<?php

namespace App\Filament\Resources\Users;

use App\Domains\Users\Actions\ReactivateUserAction;
use App\Domains\Users\Actions\SuspendUserAction;
use App\Domains\Users\Data\SuspendUserData;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Support\PhoneCipher;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.administration');
    }

    public static function getModelLabel(): string
    {
        return __('users.resource.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('users.resource.plural');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        /** @var Builder<User> $query */
        $query = parent::getEloquentQuery();

        return $actor instanceof User ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('users.fields.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('users.fields.email'))
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('password')
                ->label(__('users.fields.password'))
                ->password()
                ->revealable()
                ->minLength(10)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('role')
                ->label(__('users.fields.role'))
                ->options(collect(UserRole::cases())->mapWithKeys(
                    static fn (UserRole $role): array => [$role->value => $role->label()],
                )->all())
                ->required()
                ->afterStateHydrated(function (Select $component, ?User $record): void {
                    $component->state($record?->getRoleNames()->first());
                }),
            TextInput::make('phone')
                ->label(__('users.fields.phone'))
                ->tel()
                ->helperText(__('users.messages.phone_hint'))
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! filled($value)) {
                        return;
                    }

                    try {
                        PhoneCipher::normalize((string) $value);
                    } catch (InvalidArgumentException) {
                        $fail(__('validation.regex', ['attribute' => __('users.fields.phone')]));
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('users.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('users.fields.email'))
                    ->searchable(),
                TextColumn::make('role')
                    ->label(__('users.fields.role'))
                    ->state(fn (User $record): string => UserRole::tryFrom((string) $record->getRoleNames()->first())?->label() ?? '—'),
                TextColumn::make('phone_masked')
                    ->label(__('users.fields.phone_masked'))
                    ->state(fn (User $record): string => filled($record->phone_encrypted)
                        ? PhoneCipher::mask((string) $record->phone_encrypted)
                        : '—'),
                TextColumn::make('status')
                    ->label(__('users.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (UserStatus $state): string => $state->label())
                    ->color(fn (UserStatus $state): string => $state === UserStatus::Active ? 'success' : 'danger'),
                TextColumn::make('last_login_at')
                    ->label(__('users.fields.last_login_at'))
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('suspend')
                    ->label(__('users.actions.suspend'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->modalHeading(__('users.actions.suspend_heading'))
                    ->modalDescription(__('users.actions.suspend_description'))
                    ->schema([
                        Textarea::make('reason')
                            ->label(__('users.fields.suspension_reason'))
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->visible(fn (User $record): bool => (bool) Filament::auth()->user()?->can('suspend', $record))
                    ->action(function (User $record, array $data): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(SuspendUserAction::class)->execute($record, new SuspendUserData((string) $data['reason']), $actor);

                        Notification::make()->title(__('users.messages.suspended_success'))->success()->send();
                    }),
                Action::make('reactivate')
                    ->label(__('users.actions.reactivate'))
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('users.actions.reactivate_heading'))
                    ->visible(fn (User $record): bool => (bool) Filament::auth()->user()?->can('reactivate', $record))
                    ->action(function (User $record): void {
                        $actor = Filament::auth()->user();
                        assert($actor instanceof User);

                        app(ReactivateUserAction::class)->execute($record, $actor);

                        Notification::make()->title(__('users.messages.reactivated_success'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
