<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerPortalToken;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Data\AuthenticateOwnerPortalData;
use App\Domains\Properties\Data\OwnerPortalSessionData;
use App\Domains\Properties\Models\Property;
use App\Support\PhoneCipher;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class AuthenticateOwnerPortalAction
{
    public function execute(AuthenticateOwnerPortalData $data): OwnerPortalSessionData
    {
        $normalizedPhone = PhoneCipher::normalize($data->ownerPhone);
        $phoneHash = PhoneCipher::hash($normalizedPhone);
        $reference = strtoupper(trim($data->referenceCode));

        if ($reference === '') {
            throw new InvalidArgumentException(__('owners.portal.invalid_credentials'));
        }

        /** @var ?Owner $owner */
        $owner = Owner::query()->where('phone_hash', $phoneHash)->first();

        if ($owner === null) {
            throw new InvalidArgumentException(__('owners.portal.invalid_credentials'));
        }

        $matchesProperty = Property::query()
            ->where('owner_id', $owner->getKey())
            ->where('code', $reference)
            ->exists();

        $matchesRequest = ! $matchesProperty && OwnerRequest::query()
            ->where('owner_id', $owner->getKey())
            ->where('tracking_code', $reference)
            ->exists();

        if (! $matchesProperty && ! $matchesRequest) {
            throw new InvalidArgumentException(__('owners.portal.invalid_credentials'));
        }

        $plainToken = Str::random(64);
        $expiresAt = now()->addDays(30)->toImmutable();

        OwnerPortalToken::query()->create([
            'owner_id' => $owner->getKey(),
            'token_hash' => OwnerPortalToken::hashPlainToken($plainToken),
            'device_name' => $data->deviceName !== null ? Str::limit(trim($data->deviceName), 120, '') : null,
            'last_used_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        activity()
            ->performedOn($owner)
            ->withProperties([
                'event' => 'owner_portal_authenticated',
                'reference_type' => $matchesProperty ? 'property_code' : 'tracking_code',
            ])
            ->log('owner_portal_authenticated');

        return new OwnerPortalSessionData(
            plainToken: $plainToken,
            owner: $owner,
            expiresAt: $expiresAt,
        );
    }
}
