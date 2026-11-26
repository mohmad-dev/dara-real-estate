<?php

namespace App\Domains\Properties\Models;

use App\Domains\Properties\Enums\InstallmentFrequency;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $listing_id
 * @property string $listing_offer_type
 * @property string $plan_name_ar
 * @property bool $is_primary
 * @property bool $is_active
 * @property string $total_price
 * @property string $down_payment
 * @property string $remaining_balance
 * @property int $installments_count
 * @property string $installment_amount
 * @property InstallmentFrequency $frequency
 * @property array<int, array<string, mixed>> $extra_payments
 * @property ?CarbonInterface $delivery_date
 * @property string $extra_fees
 * @property ?string $extra_fees_notes
 * @property string $developer_or_seller
 */
class InstallmentPlan extends Model
{
    protected $attributes = [
        'listing_offer_type' => 'sale',
        'is_primary' => false,
        'is_active' => true,
        'extra_fees' => '0.00',
    ];

    protected $fillable = [
        'listing_id',
        'listing_offer_type',
        'plan_name_ar',
        'is_primary',
        'is_active',
        'total_price',
        'down_payment',
        'remaining_balance',
        'installments_count',
        'installment_amount',
        'frequency',
        'extra_payments',
        'delivery_date',
        'extra_fees',
        'extra_fees_notes',
        'developer_or_seller',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
            'total_price' => 'decimal:2',
            'down_payment' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'installments_count' => 'integer',
            'installment_amount' => 'decimal:2',
            'frequency' => InstallmentFrequency::class,
            'extra_payments' => 'array',
            'delivery_date' => 'date',
            'extra_fees' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
