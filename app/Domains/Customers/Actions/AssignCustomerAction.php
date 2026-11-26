<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\AssignCustomerData;
use App\Domains\Customers\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class AssignCustomerAction
{
    public function execute(Customer $customer, AssignCustomerData $data, User $actor): Customer
    {
        Gate::forUser($actor)->authorize('assign', $customer);

        if ($data->assignedAgentId !== null) {
            User::query()->findOrFail($data->assignedAgentId);
        }

        return DB::transaction(function () use ($customer, $data): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()->whereKey($customer->getKey())->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'assigned_agent_id' => $data->assignedAgentId,
            ])->save();

            return $locked->refresh();
        });
    }
}
