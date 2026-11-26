<?php

namespace App\Domains\Customers\Models;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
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
 * @property ContactChannel $preferred_contact_channel
 * @property ?string $budget_min
 * @property ?string $budget_max
 * @property array<int, int> $preferred_location_ids
 * @property array<int, string> $desired_categories
 * @property ?string $requirements_notes
 * @property ?int $assigned_agent_id
 * @property CustomerSource $source
 * @property CustomerStatus $status
 */
class Customer extends Model
{
    use HasActivity, SoftDeletes;

    protected $attributes = [
        'preferred_contact_channel' => 'phone',
        'preferred_location_ids' => '[]',
        'desired_categories' => '[]',
        'status' => 'new',
    ];

    protected $fillable = [
        'name',
        'phone_encrypted',
        'phone_hash',
        'preferred_contact_channel',
        'budget_min',
        'budget_max',
        'preferred_location_ids',
        'desired_categories',
        'requirements_notes',
        'assigned_agent_id',
        'source',
        'status',
    ];

    protected $hidden = [
        'phone_encrypted',
        'phone_hash',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'preferred_contact_channel' => ContactChannel::class,
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'preferred_location_ids' => 'array',
            'desired_categories' => 'array',
            'source' => CustomerSource::class,
            'status' => CustomerStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'preferred_contact_channel',
                'budget_min',
                'budget_max',
                'assigned_agent_id',
                'source',
                'status',
            ])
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
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class)->orderByDesc('created_at');
    }

    /**
     * @return HasMany<CustomerInteraction, $this>
     */
    public function interactions(): HasMany
    {
        return $this->hasMany(CustomerInteraction::class)->orderByDesc('created_at');
    }

    /**
     * @return HasMany<ConsentRecord, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(ConsentRecord::class, 'customer_id')->orderByDesc('captured_at');
    }

    public function maskedPhone(): string
    {
        return PhoneCipher::mask((string) $this->phone_encrypted);
    }

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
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

        return $query->where('assigned_agent_id', $actor->getKey());
    }
}
