<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Data\CreateOwnerRequestData;
use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Events\OwnerRequestSubmitted;
use App\Domains\Owners\Models\OwnerRequest;
use Illuminate\Support\Facades\DB;

final class CreateOwnerRequestAction
{
    public function execute(CreateOwnerRequestData $data): OwnerRequest
    {
        $request = DB::transaction(function () use ($data): OwnerRequest {
            return OwnerRequest::create([
                'tracking_code' => $this->generateUniqueTrackingCode(),
                'owner_id' => $data->ownerId,
                'property_id' => $data->propertyId,
                'listing_id' => $data->listingId,
                'request_type' => $data->requestType,
                'payload' => $data->payload,
                'status' => OwnerRequestStatus::Pending,
            ]);
        });

        OwnerRequestSubmitted::dispatch(
            (int) $request->getKey(),
            $request->tracking_code,
            $request->owner_id,
            $request->property_id,
            $request->request_type->value,
        );

        return $request;
    }

    private function generateUniqueTrackingCode(): string
    {
        $year = now()->format('Y');

        do {
            $code = sprintf('REQ-%s-%s', $year, strtoupper(bin2hex(random_bytes(4))));
        } while (OwnerRequest::query()->where('tracking_code', $code)->exists());

        return $code;
    }
}
