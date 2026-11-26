<?php

namespace App\Domains\Deals\Models;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $code
 * @property int $property_id
 * @property int $listing_id
 * @property ?int $installment_plan_id
 * @property ?int $owner_id
 * @property int $customer_id
 * @property int $assigned_agent_id
 * @property ?int $external_broker_id
 * @property PaymentMode $payment_mode
 * @property DealStatus $pipeline_status
 * @property ?string $agreed_price
 * @property ?string $lost_reason
 * @property ?int $commission_agreement_id
 * @property array<string, mixed> $commission_snapshot
 * @property ?CarbonInterface $agreed_at
 * @property ?CarbonInterface $completed_at
 * @property ?CarbonInterface $lost_at
 * @property int $version
 */
class Deal extends Model
{
    use HasActivity, SoftDeletes;

    protected $attributes = [
        'pipeline_status' => 'new',
        'commission_snapshot' => '{}',
        'version' => 1,
    ];

    protected $fillable = [
        'code',
        'property_id',
        'listing_id',
        'installment_plan_id',
        'owner_id',
        'customer_id',
        'assigned_agent_id',
        'external_broker_id',
        'payment_mode',
        'pipeline_status',
        'agreed_price',
        'lost_reason',
        'commission_agreement_id',
        'commission_snapshot',
        'agreed_at',
        'completed_at',
        'lost_at',
        'version',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'payment_mode' => PaymentMode::class,
            'pipeline_status' => DealStatus::class,
            'agreed_price' => 'decimal:2',
            'commission_snapshot' => 'array',
            'agreed_at' => 'datetime',
            'completed_at' => 'datetime',
            'lost_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'pipeline_status', 'agreed_price', 'assigned_agent_id', 'lost_reason'])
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
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function installmentPlan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class);
    }

    /**
     * @return BelongsTo<Owner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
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
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * @return BelongsTo<ExternalBroker, $this>
     */
    public function externalBroker(): BelongsTo
    {
        return $this->belongsTo(ExternalBroker::class);
    }

    /**
     * @return BelongsTo<CommissionAgreement, $this>
     */
    public function commissionAgreement(): BelongsTo
    {
        return $this->belongsTo(CommissionAgreement::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class)->orderByDesc('created_at');
    }

    /**
     * @param  Builder<Deal>  $query
     * @return Builder<Deal>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::DealsManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::DealsViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('assigned_agent_id', $actor->getKey());
    }
}
