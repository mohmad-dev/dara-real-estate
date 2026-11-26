<?php

namespace App\Domains\Owners\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $token_hash
 * @property ?string $device_name
 * @property ?CarbonImmutable $last_used_at
 * @property CarbonImmutable $expires_at
 * @property ?CarbonImmutable $revoked_at
 */
class OwnerPortalToken extends Model
{
    protected $fillable = [
        'owner_id',
        'token_hash',
        'device_name',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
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
     * @param  Builder<OwnerPortalToken>  $query
     * @return Builder<OwnerPortalToken>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    public static function hashPlainToken(string $plainToken): string
    {
        return hash('sha256', trim($plainToken));
    }
}
