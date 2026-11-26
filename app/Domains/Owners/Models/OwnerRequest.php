<?php

namespace App\Domains\Owners\Models;

use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $tracking_code
 * @property int $owner_id
 * @property int $property_id
 * @property ?int $listing_id
 * @property OwnerRequestType $request_type
 * @property array<string, mixed> $payload
 * @property OwnerRequestStatus $status
 * @property ?int $reviewed_by_user_id
 * @property ?CarbonInterface $reviewed_at
 * @property ?string $review_notes
 */
class OwnerRequest extends Model
{
    use HasActivity;

    protected $attributes = [
        'payload' => '{}',
        'status' => 'pending',
    ];

    protected $fillable = [
        'tracking_code',
        'owner_id',
        'property_id',
        'listing_id',
        'request_type',
        'payload',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'review_notes',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'request_type' => OwnerRequestType::class,
            'payload' => 'array',
            'status' => OwnerRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tracking_code', 'request_type', 'status', 'reviewed_by_user_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Owner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /**
     * @param  Builder<OwnerRequest>  $query
     * @return Builder<OwnerRequest>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::OwnersViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        $actorId = $actor->getKey();

        return $query->whereHas('owner', static function (Builder $ownerQuery) use ($actorId): void {
            $ownerQuery->where('assigned_agent_id', $actorId);
        });
    }
}
