<?php

namespace App\Domains\Viewings\Actions;

use App\Domains\Viewings\Data\UpdateViewingStatusData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Events\ViewingCancelled;
use App\Domains\Viewings\Events\ViewingCompleted;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpdateViewingStatusAction
{
    public function execute(Viewing $viewing, UpdateViewingStatusData $data, User $actor): Viewing
    {
        Gate::forUser($actor)->authorize('update', $viewing);

        $updated = DB::transaction(function () use ($viewing, $data): Viewing {
            /** @var Viewing $locked */
            $locked = Viewing::query()->whereKey($viewing->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($data->status)) {
                throw new InvalidArgumentException(
                    "Cannot transition viewing status from {$locked->status->value} to {$data->status->value}.",
                );
            }

            $locked->forceFill([
                'status' => $data->status,
                'customer_feedback' => $data->customerFeedback ?? $locked->customer_feedback,
                'agent_notes' => $data->agentNotes ?? $locked->agent_notes,
                'completed_at' => $data->status === ViewingStatus::Completed ? now() : $locked->completed_at,
            ])->save();

            return $locked->refresh();
        });

        if ($updated->status === ViewingStatus::Completed) {
            ViewingCompleted::dispatch(
                (int) $updated->getKey(),
                $updated->property_id,
                $updated->customer_id,
                $updated->agent_id,
            );
        } elseif (in_array($updated->status, [ViewingStatus::Cancelled, ViewingStatus::NoShow], true)) {
            ViewingCancelled::dispatch((int) $updated->getKey(), $updated->status->value);
        }

        return $updated;
    }
}
