<?php

namespace App\Domains\Owners\Models;

use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $name
 * @property ?string $company_name
 * @property string $phone_encrypted
 * @property string $phone_hash
 * @property bool $is_active
 * @property ?string $notes
 */
class ExternalBroker extends Model
{
    use HasActivity, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'company_name',
        'phone_encrypted',
        'phone_hash',
        'is_active',
        'notes',
    ];

    protected $hidden = [
        'phone_encrypted',
        'phone_hash',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'company_name', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function maskedPhone(): string
    {
        return PhoneCipher::mask((string) $this->phone_encrypted);
    }

    /**
     * @param  Builder<ExternalBroker>  $query
     * @return Builder<ExternalBroker>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if (
            $actor->can(PermissionName::BrokersManage->value)
            || $actor->can(PermissionName::PropertiesApprove->value)
            || $actor->can(PermissionName::FinanceViewAny->value)
        ) {
            return $query;
        }

        if ($actor->can(PermissionName::PropertiesViewAny->value)) {
            return $query->where('is_active', true);
        }

        return $query->whereRaw('1 = 0');
    }
}
