<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\UpdateInquiryStatusData;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Events\InquiryAssigned;
use App\Domains\Customers\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpdateInquiryStatusAction
{
    public function execute(Inquiry $inquiry, UpdateInquiryStatusData $data, User $actor): Inquiry
    {
        Gate::forUser($actor)->authorize('update', $inquiry);

        if ($data->assignedAgentId !== null && $data->assignedAgentId !== $inquiry->assigned_agent_id) {
            Gate::forUser($actor)->authorize('assign', $inquiry);
            User::query()->findOrFail($data->assignedAgentId);
        }

        if ($data->status === InquiryStatus::Closed && blank($data->closedReason)) {
            throw new InvalidArgumentException('Closing reason is required when closing an inquiry.');
        }

        $previousAgentId = $inquiry->assigned_agent_id;

        $updated = DB::transaction(function () use ($inquiry, $data): Inquiry {
            /** @var Inquiry $locked */
            $locked = Inquiry::query()->whereKey($inquiry->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== $data->status && ! $locked->status->canTransitionTo($data->status)) {
                throw new InvalidArgumentException(
                    "Cannot transition inquiry status from {$locked->status->value} to {$data->status->value}.",
                );
            }

            $locked->forceFill([
                'status' => $data->status,
                'assigned_agent_id' => $data->assignedAgentId ?? $locked->assigned_agent_id,
                'closed_reason' => $data->status === InquiryStatus::Closed ? $data->closedReason : $locked->closed_reason,
            ])->save();

            return $locked->refresh();
        });

        if ($updated->assigned_agent_id !== null && $updated->assigned_agent_id !== $previousAgentId) {
            InquiryAssigned::dispatch(
                (int) $updated->getKey(),
                (int) $updated->assigned_agent_id,
                (int) $actor->getKey(),
            );
        }

        return $updated;
    }
}
