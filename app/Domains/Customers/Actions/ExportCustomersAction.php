<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\ExportCustomersData;
use App\Domains\Customers\Models\Customer;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ExportCustomersAction
{
    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     phone: string,
     *     preferred_contact_channel: string,
     *     status: string,
     *     source: string,
     *     assigned_agent: ?string,
     *     created_at: string
     * }>
     */
    public function execute(ExportCustomersData $data, User $actor): array
    {
        Gate::forUser($actor)->authorize('export', Customer::class);

        if ($data->includeUnmaskedPhones && ! $actor->can(PermissionName::CustomersRevealPhone->value)) {
            throw new AuthorizationException('Unmasked phone export requires customers.reveal_phone permission.');
        }

        $reason = trim($data->reason);
        if ($reason === '') {
            throw new InvalidArgumentException('An export reason is required.');
        }

        $customers = Customer::query()
            ->with('assignedAgent')
            ->visibleTo($actor)
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($customers as $customer) {
            $rows[] = [
                'id' => (int) $customer->getKey(),
                'name' => $customer->name,
                'phone' => $data->includeUnmaskedPhones
                    ? (string) $customer->phone_encrypted
                    : $customer->maskedPhone(),
                'preferred_contact_channel' => $customer->preferred_contact_channel->value,
                'status' => $customer->status->value,
                'source' => $customer->source->value,
                'assigned_agent' => $customer->assignedAgent?->name,
                'created_at' => $customer->created_at?->toIso8601String() ?? '',
            ];
        }

        activity()
            ->causedBy($actor)
            ->event('customers_exported')
            ->withProperties([
                'count' => count($rows),
                'reason' => $reason,
                'include_unmasked_phones' => $data->includeUnmaskedPhones,
            ])
            ->log('Customers exported');

        return $rows;
    }
}
