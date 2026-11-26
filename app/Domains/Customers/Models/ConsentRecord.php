<?php

namespace App\Domains\Customers\Models;

use App\Domains\Customers\Enums\ConsentPurpose;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property ?int $customer_id
 * @property ?int $owner_id
 * @property string $phone_hash
 * @property ConsentPurpose $purpose
 * @property bool $granted
 * @property string $privacy_notice_version
 * @property ?string $source_ip_hash
 * @property CarbonInterface $captured_at
 * @property CarbonInterface $created_at
 */
class ConsentRecord extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'consents';

    protected $fillable = [
        'customer_id',
        'owner_id',
        'phone_hash',
        'purpose',
        'granted',
        'privacy_notice_version',
        'source_ip_hash',
        'captured_at',
        'created_at',
    ];

    protected $hidden = [
        'phone_hash',
        'source_ip_hash',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'purpose' => ConsentPurpose::class,
            'granted' => 'boolean',
            'captured_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
