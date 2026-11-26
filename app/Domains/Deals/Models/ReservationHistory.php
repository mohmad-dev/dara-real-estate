<?php

namespace App\Domains\Deals\Models;

use App\Domains\Deals\Enums\ReservationStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $reservation_id
 * @property ?string $from_status
 * @property ReservationStatus $to_status
 * @property string $reason
 * @property ?int $changed_by_user_id
 * @property array<string, mixed> $metadata
 * @property CarbonInterface $created_at
 */
class ReservationHistory extends Model
{
    public const UPDATED_AT = null;

    protected $attributes = [
        'metadata' => '{}',
    ];

    protected $fillable = [
        'reservation_id',
        'from_status',
        'to_status',
        'reason',
        'changed_by_user_id',
        'metadata',
        'created_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'to_status' => ReservationStatus::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
