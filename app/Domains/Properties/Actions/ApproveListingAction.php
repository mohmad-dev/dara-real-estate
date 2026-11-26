<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ApproveListingAction
{
    public function execute(Listing $listing, User $actor): Listing
    {
        Gate::forUser($actor)->authorize('approve', $listing->property);

        return DB::transaction(function () use ($listing): Listing {
            /** @var Listing $locked */
            $locked = Listing::query()->whereKey($listing->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->review_status->canTransitionTo(ReviewStatus::Approved)) {
                throw new InvalidStatusTransitionException('Listing cannot be approved from its current review status.');
            }

            $locked->review_status = ReviewStatus::Approved;
            $locked->version++;
            $locked->save();

            return $locked->refresh();
        });
    }
}
