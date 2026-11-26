<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Domains\Owners\Models\ExternalBroker;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class SaveExternalBrokerAction
{
    public function execute(SaveExternalBrokerData $data, User $actor, ?ExternalBroker $broker = null): ExternalBroker
    {
        Gate::forUser($actor)->authorize($broker !== null ? 'update' : 'create', $broker ?? ExternalBroker::class);

        $normalizedPhone = PhoneCipher::normalize($data->phone);
        $phoneHash = PhoneCipher::hash($normalizedPhone);

        return DB::transaction(function () use ($data, $broker, $normalizedPhone, $phoneHash): ExternalBroker {
            $duplicateQuery = ExternalBroker::query()->where('phone_hash', $phoneHash);
            if ($broker !== null) {
                $duplicateQuery->whereKeyNot($broker->getKey());
            }

            if ($duplicateQuery->exists()) {
                throw new InvalidArgumentException('An external broker with this phone number already exists.');
            }

            if ($broker !== null) {
                /** @var ExternalBroker $locked */
                $locked = ExternalBroker::query()->whereKey($broker->getKey())->lockForUpdate()->firstOrFail();
                $locked->forceFill([
                    'name' => trim($data->name),
                    'company_name' => $data->companyName,
                    'phone_encrypted' => $normalizedPhone,
                    'phone_hash' => $phoneHash,
                    'is_active' => $data->isActive,
                    'notes' => $data->notes,
                ])->save();

                return $locked->refresh();
            }

            return ExternalBroker::create([
                'name' => trim($data->name),
                'company_name' => $data->companyName,
                'phone_encrypted' => $normalizedPhone,
                'phone_hash' => $phoneHash,
                'is_active' => $data->isActive,
                'notes' => $data->notes,
            ]);
        });
    }
}
