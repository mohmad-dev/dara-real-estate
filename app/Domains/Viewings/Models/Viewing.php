<?php

namespace App\Domains\Viewings\Models;

use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $property_id
 * @property ?int $listing_id
 * @property int $customer_id
 * @property ?int $inquiry_id
 * @property int $agent_id
 * @property CarbonInterface $scheduled_at
 * @property ?CarbonInterface $rescheduled_from
 * @property ViewingStatus $status
 * @property ?string $customer_feedback
 * @property ?string $agent_notes
 * @property ?CarbonInterface $completed_at
 */
class Viewing extends Model
{
    use HasActivity;

    protected $attributes = [
        'status' => 'scheduled',
    ];

    protected $fillable = [
        'property_id',
        'listing_id',
        'customer_id',
        'inquiry_id',
        'agent_id',
        'scheduled_at',
        'rescheduled_from',
        'status',
        'customer_feedback',
        'agent_notes',
        'completed_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'rescheduled_from' => 'datetime',
            'status' => ViewingStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['property_id', 'agent_id', 'scheduled_at', 'rescheduled_from', 'status'])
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
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Inquiry, $this>
     */
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /**
     * @param  Builder<Viewing>  $query
     * @return Builder<Viewing>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::CustomersRevealPhone->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::ViewingsViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('agent_id', $actor->getKey());
    }
}
