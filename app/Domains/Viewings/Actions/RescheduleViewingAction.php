<?php

namespace App\Domains\Viewings\Actions;

use App\Domains\Viewings\Data\RescheduleViewingData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Events\ViewingRescheduled;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RescheduleViewingAction
{
    public function execute(Viewing $viewing, RescheduleViewingData $data, User $actor): Viewing
    {
        Gate::forUser($actor)->authorize('update', $viewing);

        $previousAt = $viewing->scheduled_at->toIso8601String();

        $updated = DB::transaction(function () use ($viewing, $data): Viewing {
            /** @var Viewing $locked */
            $locked = Viewing::query()->whereKey($viewing->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ViewingStatus::Scheduled, ViewingStatus::Confirmed], true)) {
                throw new InvalidArgumentException('Only scheduled or confirmed viewings can be rescheduled.');
            }

            $locked->forceFill([
                'rescheduled_from' => $locked->scheduled_at,
                'scheduled_at' => $data->newScheduledAt,
                'agent_notes' => $data->agentNotes ?? $locked->agent_notes,
            ])->save();

            return $locked->refresh();
        });

        ViewingRescheduled::dispatch(
            (int) $updated->getKey(),
            $previousAt,
            $updated->scheduled_at->toIso8601String(),
        );

        return $updated;
    }
}
