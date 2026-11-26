<?php

namespace App\Domains\Properties\Models;

use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $property_id
 * @property int $verified_by_user_id
 * @property VerificationTrigger $trigger_type
 * @property AvailabilityStatus $previous_availability_status
 * @property AvailabilityStatus $resulting_availability_status
 * @property VerificationMethod $verification_method
 * @property ?string $notes
 * @property CarbonInterface $verified_at
 * @property CarbonInterface $next_due_at
 * @property CarbonInterface $created_at
 */
class PropertyVerification extends Model
{
    public const ?string UPDATED_AT = null;

    protected $fillable = [
        'property_id',
        'verified_by_user_id',
        'trigger_type',
        'previous_availability_status',
        'resulting_availability_status',
        'verification_method',
        'notes',
        'verified_at',
        'next_due_at',
        'created_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'trigger_type' => VerificationTrigger::class,
            'previous_availability_status' => AvailabilityStatus::class,
            'resulting_availability_status' => AvailabilityStatus::class,
            'verification_method' => VerificationMethod::class,
            'verified_at' => 'datetime',
            'next_due_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
