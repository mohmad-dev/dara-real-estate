<?php

namespace App\Domains\Owners\Models;

use App\Domains\Owners\Enums\CommunicationChannel;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $owner_id
 * @property ?int $property_id
 * @property int $user_id
 * @property CommunicationChannel $channel
 * @property string $summary
 * @property CarbonInterface $communicated_at
 */
class OwnerCommunication extends Model
{
    protected $fillable = [
        'owner_id',
        'property_id',
        'user_id',
        'channel',
        'summary',
        'communicated_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'channel' => CommunicationChannel::class,
            'communicated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Owner, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
