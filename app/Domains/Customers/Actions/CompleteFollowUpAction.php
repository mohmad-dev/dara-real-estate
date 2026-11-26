<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Models\CustomerInteraction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class CompleteFollowUpAction
{
    public function execute(CustomerInteraction $interaction, User $actor): CustomerInteraction
    {
        Gate::forUser($actor)->authorize('logInteraction', $interaction->customer);

        if ($interaction->follow_up_completed_at === null) {
            $interaction->forceFill([
                'follow_up_completed_at' => now(),
            ])->save();
        }

        return $interaction->refresh();
    }
}
