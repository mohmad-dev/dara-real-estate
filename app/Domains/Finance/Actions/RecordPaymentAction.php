<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Data\RecordPaymentData;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Events\PaymentRecorded;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Finance\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RecordPaymentAction
{
    public function execute(LedgerEntry $entry, RecordPaymentData $data, User $actor): Payment
    {
        Gate::forUser($actor)->authorize('recordPayment', $entry);

        if (bccomp($data->amount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }

        $payment = DB::transaction(function () use ($entry, $data, $actor): Payment {
            /** @var LedgerEntry $locked */
            $locked = LedgerEntry::query()->whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [LedgerEntryStatus::Void, LedgerEntryStatus::Paid], true)) {
                throw new InvalidArgumentException('Cannot record a payment on a paid or void ledger entry.');
            }

            if (bccomp($data->amount, $locked->outstanding_amount, 2) > 0) {
                throw new InvalidArgumentException('Payment amount exceeds the outstanding balance.');
            }

            $created = Payment::create([
                'ledger_entry_id' => $locked->getKey(),
                'amount' => $data->amount,
                'payment_method' => $data->paymentMethod,
                'reference_number' => $data->referenceNumber,
                'paid_at' => $data->paidAt ?? now(),
                'recorded_by_user_id' => $actor->getKey(),
                'notes' => $data->notes,
            ]);

            $newPaid = bcadd($locked->paid_amount, $data->amount, 2);
            $newOutstanding = bcsub($locked->total_amount, $newPaid, 2);
            $newStatus = bccomp($newOutstanding, '0.00', 2) === 0
                ? LedgerEntryStatus::Paid
                : LedgerEntryStatus::PartiallyPaid;

            $locked->forceFill([
                'paid_amount' => $newPaid,
                'outstanding_amount' => $newOutstanding,
                'status' => $newStatus,
            ])->save();

            return $created;
        });

        PaymentRecorded::dispatch(
            (int) $payment->getKey(),
            $payment->ledger_entry_id,
            $payment->amount,
            $payment->payment_method->value,
        );

        return $payment;
    }
}
