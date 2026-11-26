<?php

namespace App\Domains\Reports\Models;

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
 * @property int $user_id
 * @property CarbonInterface $period_month
 * @property int $target_viewings
 * @property int $target_deals
 * @property string $target_sales_volume
 * @property ?int $set_by_user_id
 * @property ?string $notes
 */
class AgentTarget extends Model
{
    use HasActivity;

    protected $attributes = [
        'target_viewings' => 0,
        'target_deals' => 0,
        'target_sales_volume' => '0.00',
    ];

    protected $fillable = [
        'user_id',
        'period_month',
        'target_viewings',
        'target_deals',
        'target_sales_volume',
        'set_by_user_id',
        'notes',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'target_viewings' => 'integer',
            'target_deals' => 'integer',
            'target_sales_volume' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['user_id', 'period_month', 'target_viewings', 'target_deals', 'target_sales_volume'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by_user_id');
    }

    /**
     * @param  Builder<AgentTarget>  $query
     * @return Builder<AgentTarget>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::ReportsViewOperational->value)
            || $actor->can(PermissionName::ReportsViewFinancial->value)
        ) {
            return $query;
        }

        if (! $actor->can(PermissionName::ReportsViewOwn->value)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('user_id', $actor->getKey());
    }
}
