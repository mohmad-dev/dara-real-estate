<?php

namespace App\Filament\Resources\Viewings\Pages;

use App\Domains\Viewings\Actions\ScheduleViewingAction;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Filament\Resources\Viewings\ViewingResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateViewing extends CreateRecord
{
    protected static string $resource = ViewingResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(ScheduleViewingAction::class)->execute(
            new ScheduleViewingData(
                propertyId: (int) $data['property_id'],
                customerId: (int) $data['customer_id'],
                scheduledAt: CarbonImmutable::parse((string) $data['scheduled_at']),
                listingId: isset($data['listing_id']) ? (int) $data['listing_id'] : null,
                inquiryId: isset($data['inquiry_id']) ? (int) $data['inquiry_id'] : null,
                agentId: isset($data['agent_id']) ? (int) $data['agent_id'] : null,
                agentNotes: isset($data['agent_notes']) ? (string) $data['agent_notes'] : null,
            ),
            $actor,
        );
    }
}
