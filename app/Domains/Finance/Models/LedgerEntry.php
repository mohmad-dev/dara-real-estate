<?php

namespace App\Domains\Finance\Models;

use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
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
 * @property ?int $deal_id
 * @property ?int $property_id
 * @property LedgerEntryType $entry_type
 * @property LedgerDirection $direction
 * @property ?LedgerPartyType $party_type
 * @property ?int $party_id
 * @property string $description
 * @property string $total_amount
 * @property string $paid_amount
 * @property string $outstanding_amount
 * @property LedgerEntryStatus $status
 * @property ?CarbonInterface $due_date
 */
class LedgerEntry extends Model
{
    use HasActivity;

    protected $attributes = [
        'paid_amount' => '0.00',
        'status' => 'pending',
    ];

    protected $fillable = [
        'deal_id',
        'property_id',
        'entry_type',
        'direction',
        'party_type',
        'party_id',
        'description',
        'total_amount',
        'paid_amount',
        'outstanding_amount',
        'status',
        'due_date',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => LedgerEntryType::class,
            'direction' => LedgerDirection::class,
            'party_type' => LedgerPartyType::class,
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'status' => LedgerEntryStatus::class,
            'due_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['entry_type', 'direction', 'total_amount', 'paid_amount', 'outstanding_amount', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_at');
    }

    /**
     * @param  Builder<LedgerEntry>  $query
     * @return Builder<LedgerEntry>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
        ) {
            return $query;
        }

        if ($actor->can(PermissionName::ReportsViewOwn->value)) {
            return $query->where('entry_type', LedgerEntryType::AgentCommissionPayable->value)
                ->where('party_type', LedgerPartyType::User->value)
                ->where('party_id', $actor->getKey());
        }

        return $query->whereRaw('1 = 0');
    }
}
