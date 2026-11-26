<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\LogCustomerInteractionData;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Events\FollowUpScheduled;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class LogCustomerInteractionAction
{
    public function execute(LogCustomerInteractionData $data, User $actor): CustomerInteraction
    {
        $customer = Customer::query()->findOrFail($data->customerId);
        Gate::forUser($actor)->authorize('logInteraction', $customer);

        $interaction = DB::transaction(function () use ($customer, $data, $actor): CustomerInteraction {
            $created = CustomerInteraction::create([
                'customer_id' => $customer->getKey(),
                'user_id' => $actor->getKey(),
                'channel' => $data->channel,
                'summary' => trim($data->summary),
                'next_follow_up_at' => $data->nextFollowUpAt,
            ]);

            if ($customer->status === CustomerStatus::New) {
                $customer->forceFill([
                    'status' => CustomerStatus::Contacted,
                ])->save();
            }

            return $created;
        });

        if ($interaction->next_follow_up_at !== null) {
            FollowUpScheduled::dispatch(
                (int) $interaction->getKey(),
                $interaction->customer_id,
                (int) $actor->getKey(),
                $interaction->next_follow_up_at->toIso8601String(),
            );
        }

        return $interaction;
    }
}
