<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class VoidLedgerEntryAction
{
    public function execute(LedgerEntry $entry, User $actor): LedgerEntry
    {
        Gate::forUser($actor)->authorize('void', $entry);

        return DB::transaction(function () use ($entry): LedgerEntry {
            /** @var LedgerEntry $locked */
            $locked = LedgerEntry::query()->whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            if (bccomp($locked->paid_amount, '0.00', 2) > 0) {
                throw new InvalidArgumentException('Cannot void a ledger entry that already has recorded payments.');
            }

            if ($locked->status === LedgerEntryStatus::Void) {
                return $locked;
            }

            $locked->forceFill([
                'status' => LedgerEntryStatus::Void,
            ])->save();

            return $locked->refresh();
        });
    }
}
