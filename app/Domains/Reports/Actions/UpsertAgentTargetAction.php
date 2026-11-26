<?php

namespace App\Domains\Reports\Actions;

use App\Domains\Reports\Data\UpsertAgentTargetData;
use App\Domains\Reports\Models\AgentTarget;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpsertAgentTargetAction
{
    public function execute(UpsertAgentTargetData $data, User $actor): AgentTarget
    {
        Gate::forUser($actor)->authorize('upsert', AgentTarget::class);

        if ($data->targetViewings < 0 || $data->targetDeals < 0) {
            throw new InvalidArgumentException('Target counts cannot be negative.');
        }

        /** @var numeric-string $volume */
        $volume = is_numeric($data->targetSalesVolume) ? $data->targetSalesVolume : '-1';
        if (bccomp($volume, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Target sales volume cannot be negative.');
        }

        User::query()->findOrFail($data->userId);

        $normalizedMonth = $data->periodMonth->copy()->startOfMonth()->toDateString();

        return DB::transaction(static function () use ($data, $actor, $normalizedMonth, $volume): AgentTarget {
            return AgentTarget::updateOrCreate(
                [
                    'user_id' => $data->userId,
                    'period_month' => $normalizedMonth,
                ],
                [
                    'target_viewings' => $data->targetViewings,
                    'target_deals' => $data->targetDeals,
                    'target_sales_volume' => number_format((float) $volume, 2, '.', ''),
                    'set_by_user_id' => $actor->getKey(),
                    'notes' => $data->notes,
                ],
            );
        });
    }
}
