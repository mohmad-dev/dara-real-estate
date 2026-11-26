<?php

namespace App\Domains\Customers\Models;

use App\Domains\Customers\Enums\InteractionChannel;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $user_id
 * @property InteractionChannel $channel
 * @property string $summary
 * @property ?CarbonInterface $next_follow_up_at
 * @property ?CarbonInterface $follow_up_completed_at
 */
class CustomerInteraction extends Model
{
    protected $fillable = [
        'customer_id',
        'user_id',
        'channel',
        'summary',
        'next_follow_up_at',
        'follow_up_completed_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'channel' => InteractionChannel::class,
            'next_follow_up_at' => 'datetime',
            'follow_up_completed_at' => 'datetime',
        ];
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<CustomerInteraction>  $query
     * @return Builder<CustomerInteraction>
     */
    public function scopeOpenFollowUps(Builder $query): Builder
    {
        return $query->whereNull('follow_up_completed_at')
            ->whereNotNull('next_follow_up_at');
    }
}
