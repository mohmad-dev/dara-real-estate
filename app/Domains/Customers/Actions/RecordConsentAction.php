<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\RecordConsentData;
use App\Domains\Customers\Models\ConsentRecord;
use App\Support\PhoneCipher;

final class RecordConsentAction
{
    public function execute(RecordConsentData $data): ConsentRecord
    {
        $now = now();
        $phoneHash = PhoneCipher::hash($data->phone);
        $sourceIpHash = filled($data->sourceIp)
            ? hash_hmac('sha256', (string) $data->sourceIp, (string) config('brokerage.phone_hmac_key', ''))
            : null;

        return ConsentRecord::create([
            'customer_id' => $data->customerId,
            'owner_id' => $data->ownerId,
            'phone_hash' => $phoneHash,
            'purpose' => $data->purpose,
            'granted' => $data->granted,
            'privacy_notice_version' => $data->privacyNoticeVersion,
            'source_ip_hash' => $sourceIpHash,
            'captured_at' => $now,
            'created_at' => $now,
        ]);
    }
}
