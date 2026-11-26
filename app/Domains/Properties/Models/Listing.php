<?php

namespace App\Domains\Properties\Models;

use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Models\User;
use App\Support\ArabicNormalizer;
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
 * @property int $property_id
 * @property OfferType $offer_type
 * @property string $asking_price
 * @property string $currency
 * @property bool $accepts_cash
 * @property ?string $cash_price
 * @property bool $accepts_installments
 * @property ?RentPeriod $rent_period
 * @property bool $is_negotiable
 * @property bool $discloses_active_tenancy
 * @property ?string $tenancy_disclosure_summary
 * @property ReviewStatus $review_status
 * @property PublicationStatus $publication_status
 * @property ?CarbonInterface $published_at
 * @property ?string $hidden_reason
 * @property ?CarbonInterface $closed_at
 * @property ?string $closed_reason
 * @property ?CarbonInterface $archived_at
 * @property int $version
 */
class Listing extends Model
{
    use HasActivity, SoftDeletes;

    protected $attributes = [
        'currency' => 'EGP',
        'accepts_cash' => true,
        'accepts_installments' => false,
        'is_negotiable' => false,
        'discloses_active_tenancy' => false,
        'review_status' => 'pending',
        'publication_status' => 'draft',
        'version' => 1,
    ];

    protected $fillable = [
        'property_id',
        'offer_type',
        'asking_price',
        'currency',
        'accepts_cash',
        'cash_price',
        'accepts_installments',
        'rent_period',
        'is_negotiable',
        'discloses_active_tenancy',
        'tenancy_disclosure_summary',
        'review_status',
        'publication_status',
        'published_at',
        'hidden_reason',
        'closed_at',
        'closed_reason',
        'archived_at',
        'version',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'offer_type' => OfferType::class,
            'asking_price' => 'decimal:2',
            'accepts_cash' => 'boolean',
            'cash_price' => 'decimal:2',
            'accepts_installments' => 'boolean',
            'rent_period' => RentPeriod::class,
            'is_negotiable' => 'boolean',
            'discloses_active_tenancy' => 'boolean',
            'review_status' => ReviewStatus::class,
            'publication_status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'offer_type',
                'asking_price',
                'accepts_cash',
                'cash_price',
                'accepts_installments',
                'review_status',
                'publication_status',
                'discloses_active_tenancy',
                'closed_reason',
            ])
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
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * @return HasMany<InstallmentPlan, $this>
     */
    public function activeInstallmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class)->where('is_active', true);
    }

    /**
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        return $query->whereHas('property', static function (Builder $propertyQuery) use ($actor): void {
            /** @var Builder<Property> $propertyQuery */
            $propertyQuery->visibleTo($actor);
        });
    }

    /**
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('review_status', ReviewStatus::Approved->value)
            ->where('publication_status', PublicationStatus::Published->value)
            ->whereHas('property', static function (Builder $propertyQuery): void {
                $propertyQuery->where('review_status', ReviewStatus::Approved->value)
                    ->where(static function (Builder $availQuery): void {
                        $availQuery->whereIn('availability_status', ['available', 'reserved'])
                            ->orWhere(static function (Builder $rentedSale): void {
                                $rentedSale->where('availability_status', 'rented')
                                    ->where('owner_authorizes_sale_while_rented', true);
                            });
                    });
            })
            ->where(static function (Builder $tenancyCheck): void {
                $tenancyCheck->where('offer_type', OfferType::Rent->value)
                    ->whereHas('property', static fn (Builder $p) => $p->where('availability_status', '!=', 'rented'))
                    ->orWhere(static function (Builder $saleCheck): void {
                        $saleCheck->where('offer_type', OfferType::Sale->value)
                            ->where(static function (Builder $saleInner): void {
                                $saleInner->whereHas('property', static fn (Builder $p) => $p->where('availability_status', '!=', 'rented'))
                                    ->orWhere('discloses_active_tenancy', true);
                            });
                    });
            });
    }

    /**
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    public function scopeWithActiveInstallments(Builder $query): Builder
    {
        return $query
            ->where('offer_type', OfferType::Sale->value)
            ->where('accepts_installments', true)
            ->whereHas('activeInstallmentPlans');
    }

    /**
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    public function scopeSearchArabic(Builder $query, ?string $term): Builder
    {
        $normalized = ArabicNormalizer::normalize($term);
        if ($normalized === '') {
            return $query;
        }

        $tokens = array_filter(explode(' ', $normalized), static fn (string $token): bool => $token !== '');

        return $query->whereHas('property', static function (Builder $propertyQuery) use ($tokens): void {
            foreach ($tokens as $token) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
                $like = "%{$escaped}%";

                $propertyQuery->where(static function (Builder $match) use ($like): void {
                    $match->where('search_text_normalized', 'ilike', $like)
                        ->orWhere('address_normalized', 'ilike', $like)
                        ->orWhere('code', 'ilike', $like);
                });
            }
        });
    }
}
