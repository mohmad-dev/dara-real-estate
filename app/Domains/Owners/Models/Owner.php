<?php

namespace App\Domains\Owners\Models;

use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $name
 * @property string $phone_encrypted
 * @property string $phone_hash
 * @property ?string $secondary_phone_encrypted
 * @property OwnerType $owner_type
 * @property ?string $notes
 * @property ?int $assigned_agent_id
 */
class Owner extends Model
{
    use HasActivity, SoftDeletes;

    protected $attributes = [
        'owner_type' => 'individual',
    ];

    protected $fillable = [
        'name',
        'phone_encrypted',
        'phone_hash',
        'secondary_phone_encrypted',
        'owner_type',
        'notes',
        'assigned_agent_id',
    ];

    protected $hidden = [
        'phone_encrypted',
        'phone_hash',
        'secondary_phone_encrypted',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'secondary_phone_encrypted' => 'encrypted',
            'owner_type' => OwnerType::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'owner_type', 'assigned_agent_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * @return HasMany<OwnerRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(OwnerRequest::class)->orderByDesc('created_at');
    }

    /**
     * @return HasMany<OwnerCommunication, $this>
     */
    public function communications(): HasMany
    {
        return $this->hasMany(OwnerCommunication::class)->orderByDesc('communicated_at');
    }

    public function maskedPhone(): string
    {
        return PhoneCipher::mask((string) $this->phone_encrypted);
    }

    /**
     * @param  Builder<Owner>  $query
     * @return Builder<Owner>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::OwnersViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        $actorId = $actor->getKey();

        return $query->where(static function (Builder $scoped) use ($actorId): void {
            $scoped->where('assigned_agent_id', $actorId)
                ->orWhereExists(static function ($sub) use ($actorId): void {
                    $sub->selectRaw('1')
                        ->from('properties')
                        ->whereColumn('properties.owner_id', 'owners.id')
                        ->whereNull('properties.deleted_at')
                        ->where(static function ($propScope) use ($actorId): void {
                            $propScope->where('properties.assigned_agent_id', $actorId)
                                ->orWhere('properties.submitted_by_user_id', $actorId);
                        });
                });
        });
    }
}
