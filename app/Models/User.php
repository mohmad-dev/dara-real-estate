<?php

namespace App\Models;

use App\Domains\Users\Enums\PermissionName;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $phone_encrypted
 * @property ?string $phone_hash
 * @property UserStatus $status
 * @property ?CarbonInterface $suspended_at
 * @property ?string $suspension_reason
 * @property ?CarbonInterface $last_login_at
 */
#[Fillable([
    'name',
    'email',
    'password',
    'phone_encrypted',
    'phone_hash',
    'status',
    'suspended_at',
    'suspension_reason',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token', 'phone_encrypted', 'phone_hash'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasActivity, HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_encrypted' => 'encrypted',
            'status' => UserStatus::class,
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Sensitive attributes (password, phone) are deliberately never logged.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'status', 'suspended_at', 'suspension_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isActive() && $this->hasAnyRole(UserRole::values());
    }

    /**
     * Restrict a user query to the records the actor may see.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->can(PermissionName::UsersViewAny->value)) {
            return $query;
        }

        return $query->whereKey($actor->getKey());
    }
}
