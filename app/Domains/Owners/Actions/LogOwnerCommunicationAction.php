<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Data\LogOwnerCommunicationData;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerCommunication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class LogOwnerCommunicationAction
{
    public function execute(LogOwnerCommunicationData $data, User $actor): OwnerCommunication
    {
        $owner = Owner::query()->findOrFail($data->ownerId);
        Gate::forUser($actor)->authorize('logCommunication', $owner);

        if ($data->propertyId !== null && ! DB::table('properties')->where('id', $data->propertyId)->exists()) {
            throw new InvalidArgumentException("Referenced property #{$data->propertyId} does not exist.");
        }

        return OwnerCommunication::create([
            'owner_id' => $owner->getKey(),
            'property_id' => $data->propertyId,
            'user_id' => $actor->getKey(),
            'channel' => $data->channel,
            'summary' => trim($data->summary),
            'communicated_at' => $data->communicatedAt ?? now(),
        ]);
    }
}
