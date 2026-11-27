<?php

namespace App\Domains\Properties\Models;

use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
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
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $code
 * @property string $slug
 * @property PropertySourceType $source_type
 * @property ?int $owner_id
 * @property ?int $external_broker_id
 * @property ?int $project_id
 * @property ?int $submitted_by_user_id
 * @property ?int $assigned_agent_id
 * @property int $location_id
 * @property PropertyCategory $category
 * @property string $area_sqm
 * @property ?int $rooms_count
 * @property ?int $bathrooms_count
 * @property ?int $floor_number
 * @property ?int $total_floors
 * @property FinishingStatus $finishing_status
 * @property ?string $address_details_ar
 * @property ?string $address_normalized
 * @property ?string $latitude
 * @property ?string $longitude
 * @property string $title_ar
 * @property ?string $description_ar
 * @property array<string, mixed> $features
 * @property string $search_text_normalized
 * @property ?string $listing_agreement_ref
 * @property ReviewStatus $review_status
 * @property ?string $rejection_reason
 * @property AvailabilityStatus $availability_status
 * @property bool $owner_authorizes_sale_while_rented
 * @property ?CarbonInterface $lease_end_date
 * @property ?string $current_monthly_rent
 * @property ?bool $tenant_vacates_on_sale
 * @property ?string $lease_terms_summary
 * @property ?CarbonInterface $last_verified_at
 * @property ?CarbonInterface $verification_due_at
 * @property ?int $verified_by_user_id
 * @property ?CarbonInterface $verification_notified_at
 * @property ?string $internal_notes
 * @property int $version
 */
class Property extends Model implements HasMedia
{
    use HasActivity, InteractsWithMedia, SoftDeletes;

    protected $attributes = [
        'review_status' => 'pending',
        'availability_status' => 'available',
        'owner_authorizes_sale_while_rented' => false,
        'version' => 1,
    ];

    protected $fillable = [
        'code',
        'slug',
        'source_type',
        'owner_id',
        'external_broker_id',
        'project_id',
        'submitted_by_user_id',
        'assigned_agent_id',
        'location_id',
        'category',
        'area_sqm',
        'rooms_count',
        'bathrooms_count',
        'floor_number',
        'total_floors',
        'finishing_status',
        'address_details_ar',
        'address_normalized',
        'latitude',
        'longitude',
        'title_ar',
        'description_ar',
        'features',
        'search_text_normalized',
        'listing_agreement_ref',
        'review_status',
        'rejection_reason',
        'availability_status',
        'owner_authorizes_sale_while_rented',
        'lease_end_date',
        'current_monthly_rent',
        'tenant_vacates_on_sale',
        'lease_terms_summary',
        'last_verified_at',
        'verification_due_at',
        'verified_by_user_id',
        'verification_notified_at',
        'internal_notes',
        'version',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'source_type' => PropertySourceType::class,
            'category' => PropertyCategory::class,
            'area_sqm' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'rooms_count' => 'integer',
            'bathrooms_count' => 'integer',
            'floor_number' => 'integer',
            'total_floors' => 'integer',
            'finishing_status' => FinishingStatus::class,
            'features' => 'array',
            'review_status' => ReviewStatus::class,
            'availability_status' => AvailabilityStatus::class,
            'owner_authorizes_sale_while_rented' => 'boolean',
            'lease_end_date' => 'date',
            'current_monthly_rent' => 'decimal:2',
            'tenant_vacates_on_sale' => 'boolean',
            'last_verified_at' => 'datetime',
            'verification_due_at' => 'datetime',
            'verification_notified_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'code',
                'location_id',
                'project_id',
                'assigned_agent_id',
                'review_status',
                'availability_status',
                'last_verified_at',
                'verification_due_at',
                'owner_authorizes_sale_while_rented',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('public_photos')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('pending_owner_photos')
            ->useDisk('private')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('agreement_documents')
            ->useDisk('private')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('public_photos')
            ->nonQueued()
            ->width(400)
            ->height(300)
            ->format('webp');

        $this->addMediaConversion('card')
            ->performOnCollections('public_photos')
            ->nonQueued()
            ->width(800)
            ->height(600)
            ->format('webp');

        $this->addMediaConversion('gallery')
            ->performOnCollections('public_photos')
            ->nonQueued()
            ->width(1600)
            ->height(1200)
            ->format('webp');
    }

    /**
     * @return BelongsTo<Owner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /**
     * @return BelongsTo<ExternalBroker, $this>
     */
    public function externalBroker(): BelongsTo
    {
        return $this->belongsTo(ExternalBroker::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * @return HasMany<PropertyVerification, $this>
     */
    public function verifications(): HasMany
    {
        return $this->hasMany(PropertyVerification::class)->orderByDesc('verified_at');
    }

    /**
     * @param  Builder<Property>  $query
     * @return Builder<Property>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->can(PermissionName::PropertiesApprove->value) || $actor->can(PermissionName::FinanceViewAny->value)) {
            return $query;
        }

        if (! $actor->can(PermissionName::PropertiesViewAny->value)) {
            return $query->whereRaw('1 = 0');
        }

        $actorId = $actor->getKey();

        return $query->where(static function (Builder $scoped) use ($actorId): void {
            $scoped->where('assigned_agent_id', $actorId)
                ->orWhere('submitted_by_user_id', $actorId)
                ->orWhereHas('listings', static function (Builder $listingQuery): void {
                    $listingQuery->where('publication_status', PublicationStatus::Published->value);
                });
        });
    }

    /**
     * @param  Builder<Property>  $query
     * @return Builder<Property>
     */
    public function scopeNeedsVerification(Builder $query): Builder
    {
        return $query->whereIn('availability_status', [
            AvailabilityStatus::Available->value,
            AvailabilityStatus::PendingVerification->value,
        ])->where(static function (Builder $due): void {
            $due->whereNull('last_verified_at')
                ->orWhere('verification_due_at', '<=', now());
        });
    }

    public function needsVerification(): bool
    {
        if (! in_array($this->availability_status, [AvailabilityStatus::Available, AvailabilityStatus::PendingVerification], true)) {
            return false;
        }

        if ($this->last_verified_at === null || $this->verification_due_at === null) {
            return true;
        }

        return $this->verification_due_at->lessThanOrEqualTo(now());
    }
}
