<?php

namespace App\Domains\Deals\Models;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $property_id
 * @property ?int $deal_id
 * @property int $customer_id
 * @property int $created_by_user_id
 * @property string $deposit_amount
 * @property ReservationStatus $status
 * @property string $reason
 * @property CarbonInterface $expires_at
 * @property ?CarbonInterface $released_at
 * @property ?string $release_reason
 */
class Reservation extends Model
{
    use HasActivity;

    protected $attributes = [
        'deposit_amount' => '0.00',
        'status' => 'active',
    ];

    protected $fillable = [
        'property_id',
        'deal_id',
        'customer_id',
        'created_by_user_id',
        'deposit_amount',
        'status',
        'reason',
        'expires_at',
        'released_at',
        'release_reason',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'deposit_amount' => 'decimal:2',
            'status' => ReservationStatus::class,
            'expires_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['property_id', 'deal_id', 'status', 'expires_at', 'release_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<ReservationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ReservationHistory::class)->orderByDesc('created_at');
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::ReservationsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::DealsViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        $actorId = $actor->getKey();

        return $query->where(static function (Builder $scoped) use ($actorId): void {
            $scoped->where('created_by_user_id', $actorId)
                ->orWhereHas('deal', static function (Builder $dealQuery) use ($actorId): void {
                    $dealQuery->where('assigned_agent_id', $actorId);
                });
        });
    }
}
