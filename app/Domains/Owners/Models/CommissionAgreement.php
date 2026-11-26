<?php

namespace App\Domains\Owners\Models;

use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property AgreementPartyType $party_type
 * @property int $party_id
 * @property int $version_number
 * @property CarbonInterface $effective_from
 * @property ?CarbonInterface $effective_to
 * @property AgreementOfferType $offer_type
 * @property CommissionCalculationType $calculation_type
 * @property string $rate_or_amount
 * @property ?string $agent_split_percent
 * @property ?string $terms_notes
 * @property bool $is_active
 */
class CommissionAgreement extends Model
{
    use HasActivity;

    protected $attributes = [
        'version_number' => 1,
        'is_active' => true,
    ];

    protected $fillable = [
        'party_type',
        'party_id',
        'version_number',
        'effective_from',
        'effective_to',
        'offer_type',
        'calculation_type',
        'rate_or_amount',
        'agent_split_percent',
        'terms_notes',
        'is_active',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'party_type' => AgreementPartyType::class,
            'offer_type' => AgreementOfferType::class,
            'calculation_type' => CommissionCalculationType::class,
            'version_number' => 'integer',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'rate_or_amount' => 'decimal:4',
            'agent_split_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'party_type',
                'party_id',
                'version_number',
                'offer_type',
                'calculation_type',
                'rate_or_amount',
                'agent_split_percent',
                'effective_from',
                'effective_to',
                'is_active',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @param  Builder<CommissionAgreement>  $query
     * @return Builder<CommissionAgreement>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<CommissionAgreement>  $query
     * @return Builder<CommissionAgreement>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::FinanceViewAny->value)
            || $actor->can(PermissionName::FinanceManage->value)
            || $actor->can(PermissionName::OwnersManage->value)
            || $actor->can(PermissionName::BrokersManage->value)
        ) {
            return $query;
        }

        if ($actor->can(PermissionName::OwnersViewAny->value)) {
            return $query->where('party_type', AgreementPartyType::StaffAgent->value)
                ->where('party_id', $actor->getKey());
        }

        return $query->whereRaw('1 = 0');
    }
}
