<?php

namespace App\Domains\Notifications\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $platform
 * @property string $token
 * @property ?string $device_name
 * @property CarbonImmutable $last_seen_at
 */
class UserDeviceToken extends Model
{
    protected $fillable = [
        'user_id',
        'platform',
        'token',
        'device_name',
        'last_seen_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
