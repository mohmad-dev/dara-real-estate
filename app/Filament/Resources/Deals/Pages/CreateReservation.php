<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Domains\Deals\Actions\ReservePropertyAction;
use App\Domains\Deals\Data\ReservePropertyData;
use App\Filament\Resources\Deals\ReservationResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateReservation extends CreateRecord
{
    protected static string $resource = ReservationResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(ReservePropertyAction::class)->execute(
            new ReservePropertyData(
                propertyId: (int) $data['property_id'],
                customerId: (int) $data['customer_id'],
                expiresAt: CarbonImmutable::parse((string) $data['expires_at']),
                reason: (string) $data['reason'],
                depositAmount: number_format((float) ($data['deposit_amount'] ?? 0), 2, '.', ''),
                dealId: isset($data['deal_id']) ? (int) $data['deal_id'] : null,
            ),
            $actor,
        );
    }
}
