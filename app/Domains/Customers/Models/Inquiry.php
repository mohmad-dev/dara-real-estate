<?php

namespace App\Domains\Customers\Models;

use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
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
 * @property int $customer_id
 * @property ?int $property_id
 * @property ?int $listing_id
 * @property InquiryType $inquiry_type
 * @property ?CarbonInterface $preferred_date
 * @property ?string $message
 * @property ?int $assigned_agent_id
 * @property InquiryStatus $status
 * @property ?string $closed_reason
 */
class Inquiry extends Model
{
    use HasActivity;

    protected $attributes = [
        'status' => 'new',
    ];

    protected $fillable = [
        'customer_id',
        'property_id',
        'listing_id',
        'inquiry_type',
        'preferred_date',
        'message',
        'assigned_agent_id',
        'status',
        'closed_reason',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'inquiry_type' => InquiryType::class,
            'preferred_date' => 'date',
            'status' => InquiryStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['inquiry_type', 'assigned_agent_id', 'status', 'closed_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * @param  Builder<Inquiry>  $query
     * @return Builder<Inquiry>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::CustomersRevealPhone->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::CustomersViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        $actorId = $actor->getKey();

        return $query->where(static function (Builder $scoped) use ($actorId): void {
            $scoped->where('assigned_agent_id', $actorId)
                ->orWhereHas('customer', static function (Builder $customerQuery) use ($actorId): void {
                    $customerQuery->where('assigned_agent_id', $actorId);
                });
        });
    }
}
