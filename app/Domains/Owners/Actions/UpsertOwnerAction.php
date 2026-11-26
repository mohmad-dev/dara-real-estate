<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Models\Owner;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpsertOwnerAction
{
    public function execute(UpsertOwnerData $data, ?User $actor = null, ?Owner $owner = null): Owner
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize($owner !== null ? 'update' : 'create', $owner ?? Owner::class);
        }

        $normalizedPhone = PhoneCipher::normalize($data->phone);
        $phoneHash = PhoneCipher::hash($normalizedPhone);
        $secondaryPhone = filled($data->secondaryPhone)
            ? PhoneCipher::normalize((string) $data->secondaryPhone)
            : null;

        return DB::transaction(function () use ($data, $owner, $normalizedPhone, $phoneHash, $secondaryPhone): Owner {
            if ($owner !== null) {
                /** @var Owner $locked */
                $locked = Owner::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();

                $duplicateExists = Owner::query()
                    ->where('phone_hash', $phoneHash)
                    ->whereKeyNot($locked->getKey())
                    ->exists();

                if ($duplicateExists) {
                    throw new InvalidArgumentException('Another owner already uses this phone number.');
                }

                $locked->forceFill([
                    'name' => trim($data->name),
                    'phone_encrypted' => $normalizedPhone,
                    'phone_hash' => $phoneHash,
                    'secondary_phone_encrypted' => $secondaryPhone,
                    'owner_type' => $data->ownerType,
                    'notes' => $data->notes,
                    'assigned_agent_id' => $data->assignedAgentId,
                ])->save();

                return $locked->refresh();
            }

            /** @var ?Owner $existing */
            $existing = Owner::query()
                ->where('phone_hash', $phoneHash)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->forceFill([
                    'name' => trim($data->name) !== '' ? trim($data->name) : $existing->name,
                    'phone_encrypted' => $normalizedPhone,
                    'secondary_phone_encrypted' => $secondaryPhone ?? $existing->secondary_phone_encrypted,
                    'owner_type' => $data->ownerType,
                    'notes' => $data->notes ?? $existing->notes,
                    'assigned_agent_id' => $data->assignedAgentId ?? $existing->assigned_agent_id,
                ])->save();

                return $existing->refresh();
            }

            return Owner::create([
                'name' => trim($data->name),
                'phone_encrypted' => $normalizedPhone,
                'phone_hash' => $phoneHash,
                'secondary_phone_encrypted' => $secondaryPhone,
                'owner_type' => $data->ownerType,
                'notes' => $data->notes,
                'assigned_agent_id' => $data->assignedAgentId,
            ]);
        });
    }
}
