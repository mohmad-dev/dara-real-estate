<?php

namespace App\Domains\Finance\Models;

use App\Domains\Finance\Enums\PaymentMethod;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $ledger_entry_id
 * @property string $amount
 * @property PaymentMethod $payment_method
 * @property ?string $reference_number
 * @property CarbonInterface $paid_at
 * @property int $recorded_by_user_id
 * @property ?string $notes
 */
class Payment extends Model
{
    use HasActivity;

    protected $fillable = [
        'ledger_entry_id',
        'amount',
        'payment_method',
        'reference_number',
        'paid_at',
        'recorded_by_user_id',
        'notes',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['ledger_entry_id', 'amount', 'payment_method', 'reference_number', 'paid_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<LedgerEntry, $this>
     */
    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
