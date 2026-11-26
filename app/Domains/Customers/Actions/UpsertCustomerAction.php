<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Events\CustomerCreated;
use App\Domains\Customers\Events\DuplicateLeadDetected;
use App\Domains\Customers\Exceptions\LeadOwnershipConflictException;
use App\Domains\Customers\Models\Customer;
use App\Models\User;
use App\Support\PhoneCipher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpsertCustomerAction
{
    public function execute(UpsertCustomerData $data, ?User $actor = null, ?Customer $customer = null): Customer
    {
        $this->validateBudgets($data);

        if ($actor !== null) {
            Gate::forUser($actor)->authorize($customer !== null ? 'update' : 'create', $customer ?? Customer::class);
        }

        $normalizedPhone = PhoneCipher::normalize($data->phone);
        $phoneHash = PhoneCipher::hash($normalizedPhone);

        if ($customer !== null) {
            return $this->updateExistingCustomer($customer, $data, $actor, $normalizedPhone, $phoneHash);
        }

        /** @var array{customer: Customer, event: object} $outcome */
        $outcome = DB::transaction(function () use ($data, $actor, $normalizedPhone, $phoneHash): array {
            /** @var ?Customer $existing */
            $existing = Customer::query()
                ->where('phone_hash', $phoneHash)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $actorCanAssign = $actor !== null && $actor->can('assign', $existing);

                if (
                    $actor !== null
                    && ! $actorCanAssign
                    && $existing->assigned_agent_id !== null
                    && $existing->assigned_agent_id !== $actor->getKey()
                ) {
                    DuplicateLeadDetected::dispatch(
                        (int) $existing->getKey(),
                        $existing->assigned_agent_id,
                        (int) $actor->getKey(),
                    );

                    throw new LeadOwnershipConflictException('Unable to register this phone number for your pipeline.');
                }

                $assignedAgentId = $existing->assigned_agent_id;
                if ($actorCanAssign && $data->assignedAgentId !== null) {
                    $assignedAgentId = $data->assignedAgentId;
                } elseif ($assignedAgentId === null) {
                    $assignedAgentId = $actorCanAssign
                        ? $data->assignedAgentId
                        : $actor?->getKey();
                }

                $mergedNotes = $existing->requirements_notes;
                if (filled($data->requirementsNotes) && $data->requirementsNotes !== $existing->requirements_notes) {
                    $mergedNotes = trim(($existing->requirements_notes ? $existing->requirements_notes."\n" : '').$data->requirementsNotes);
                }

                $existing->forceFill([
                    'name' => trim($data->name) !== '' ? trim($data->name) : $existing->name,
                    'phone_encrypted' => $normalizedPhone,
                    'preferred_contact_channel' => $data->preferredContactChannel,
                    'budget_min' => $data->budgetMin ?? $existing->budget_min,
                    'budget_max' => $data->budgetMax ?? $existing->budget_max,
                    'preferred_location_ids' => $data->preferredLocationIds !== [] ? $data->preferredLocationIds : $existing->preferred_location_ids,
                    'desired_categories' => $data->desiredCategories !== [] ? $data->desiredCategories : $existing->desired_categories,
                    'requirements_notes' => $mergedNotes,
                    'assigned_agent_id' => $assignedAgentId,
                ])->save();

                return [
                    'customer' => $existing->refresh(),
                    'event' => new DuplicateLeadDetected(
                        (int) $existing->getKey(),
                        $existing->assigned_agent_id,
                        $actor?->getKey(),
                    ),
                ];
            }

            $actorCanAssign = $actor !== null && $actor->can('assign', Customer::class);
            $assignedAgentId = $actorCanAssign
                ? $data->assignedAgentId
                : $actor?->getKey();

            $created = Customer::create([
                'name' => trim($data->name),
                'phone_encrypted' => $normalizedPhone,
                'phone_hash' => $phoneHash,
                'preferred_contact_channel' => $data->preferredContactChannel,
                'budget_min' => $data->budgetMin,
                'budget_max' => $data->budgetMax,
                'preferred_location_ids' => $data->preferredLocationIds,
                'desired_categories' => $data->desiredCategories,
                'requirements_notes' => $data->requirementsNotes,
                'assigned_agent_id' => $assignedAgentId,
                'source' => $data->source,
                'status' => $data->status,
            ]);

            return [
                'customer' => $created,
                'event' => new CustomerCreated(
                    (int) $created->getKey(),
                    $created->assigned_agent_id,
                    $created->source->value,
                ),
            ];
        });

        event($outcome['event']);

        return $outcome['customer'];
    }

    private function updateExistingCustomer(
        Customer $customer,
        UpsertCustomerData $data,
        ?User $actor,
        string $normalizedPhone,
        string $phoneHash,
    ): Customer {
        return DB::transaction(function () use ($customer, $data, $actor, $normalizedPhone, $phoneHash): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()->whereKey($customer->getKey())->lockForUpdate()->firstOrFail();

            $duplicateExists = Customer::query()
                ->where('phone_hash', $phoneHash)
                ->whereKeyNot($locked->getKey())
                ->exists();

            if ($duplicateExists) {
                throw new InvalidArgumentException('Another customer record already uses this phone number.');
            }

            $canAssign = $actor !== null && $actor->can('assign', $locked);

            $locked->forceFill([
                'name' => trim($data->name),
                'phone_encrypted' => $normalizedPhone,
                'phone_hash' => $phoneHash,
                'preferred_contact_channel' => $data->preferredContactChannel,
                'budget_min' => $data->budgetMin,
                'budget_max' => $data->budgetMax,
                'preferred_location_ids' => $data->preferredLocationIds,
                'desired_categories' => $data->desiredCategories,
                'requirements_notes' => $data->requirementsNotes,
                'assigned_agent_id' => $canAssign ? $data->assignedAgentId : $locked->assigned_agent_id,
                'source' => $data->source,
                'status' => $data->status,
            ])->save();

            return $locked->refresh();
        });
    }

    private function validateBudgets(UpsertCustomerData $data): void
    {
        if ($data->budgetMin !== null && bccomp($data->budgetMin, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Minimum budget cannot be negative.');
        }

        if ($data->budgetMax !== null && bccomp($data->budgetMax, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Maximum budget cannot be negative.');
        }

        if ($data->budgetMin !== null && $data->budgetMax !== null && bccomp($data->budgetMax, $data->budgetMin, 2) < 0) {
            throw new InvalidArgumentException('Maximum budget must be greater than or equal to minimum budget.');
        }
    }
}
