<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Deals\Data\TransitionDealStatusData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Support\CommissionSnapshotCalculator;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class TransitionDealStatusAction
{
    public function execute(Deal $deal, TransitionDealStatusData $data, User $actor): Deal
    {
        Gate::forUser($actor)->authorize('update', $deal);

        if ($data->status === DealStatus::Completed) {
            throw new InvalidArgumentException('Use CompleteDealAction to complete an agreed deal.');
        }

        return DB::transaction(function () use ($deal, $data): Deal {
            /** @var Deal $locked */
            $locked = Deal::query()->whereKey($deal->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->version !== $data->expectedVersion) {
                throw new StaleVersionException('deal');
            }

            if (! $locked->pipeline_status->canTransitionTo($data->status)) {
                throw new InvalidStatusTransitionException(
                    "Cannot transition deal from {$locked->pipeline_status->value} to {$data->status->value}.",
                );
            }

            $updates = [
                'pipeline_status' => $data->status,
                'version' => $locked->version + 1,
            ];

            if ($data->status === DealStatus::Agreed) {
                $agreedPrice = $data->agreedPrice ?? $locked->agreed_price;
                if ($agreedPrice === null || bccomp($agreedPrice, '0.00', 2) <= 0) {
                    throw new InvalidArgumentException('A positive agreed price is required when moving a deal to agreed.');
                }

                $updates['agreed_price'] = $agreedPrice;
                $updates['agreed_at'] = now();
                $updates['commission_snapshot'] = CommissionSnapshotCalculator::recalculate(
                    $locked->commission_snapshot,
                    $agreedPrice,
                );
            } elseif ($data->status === DealStatus::Lost) {
                if (blank($data->lostReason)) {
                    throw new InvalidArgumentException('A reason is required when marking a deal as lost.');
                }

                $updates['lost_reason'] = trim((string) $data->lostReason);
                $updates['lost_at'] = now();
            }

            $locked->forceFill($updates)->save();

            return $locked->refresh();
        });
    }
}
