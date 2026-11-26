<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\PermissionName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class SaveListingAction
{
    public function execute(Property $property, SaveListingData $data, User $actor, ?Listing $listing = null): Listing
    {
        Gate::forUser($actor)->authorize('manage', $listing ?? Listing::class);

        $this->validatePayload($data);

        $previousPrice = $listing?->asking_price;

        $saved = DB::transaction(function () use ($property, $data, $actor, $listing): Listing {
            if ($listing !== null) {
                /** @var Listing $locked */
                $locked = Listing::query()->whereKey($listing->getKey())->lockForUpdate()->firstOrFail();

                if ($data->expectedVersion !== null && $locked->version !== $data->expectedVersion) {
                    throw new StaleVersionException('listing');
                }

                $locked->forceFill([
                    'asking_price' => $data->askingPrice,
                    'accepts_cash' => $data->offerType === OfferType::Sale ? $data->acceptsCash : true,
                    'cash_price' => $data->offerType === OfferType::Sale ? $data->cashPrice : null,
                    'accepts_installments' => $data->offerType === OfferType::Sale ? $data->acceptsInstallments : false,
                    'rent_period' => $data->offerType === OfferType::Rent ? $data->rentPeriod : null,
                    'is_negotiable' => $data->isNegotiable,
                    'discloses_active_tenancy' => $data->disclosesActiveTenancy,
                    'tenancy_disclosure_summary' => $data->tenancyDisclosureSummary,
                    'version' => $locked->version + 1,
                ])->save();

                return $locked->refresh();
            }

            $reviewStatus = $actor->can(PermissionName::PropertiesApprove->value)
                ? ReviewStatus::Approved
                : ReviewStatus::Pending;

            return Listing::create([
                'property_id' => $property->getKey(),
                'offer_type' => $data->offerType,
                'asking_price' => $data->askingPrice,
                'currency' => 'EGP',
                'accepts_cash' => $data->offerType === OfferType::Sale ? $data->acceptsCash : true,
                'cash_price' => $data->offerType === OfferType::Sale ? $data->cashPrice : null,
                'accepts_installments' => $data->offerType === OfferType::Sale ? $data->acceptsInstallments : false,
                'rent_period' => $data->offerType === OfferType::Rent ? $data->rentPeriod : null,
                'is_negotiable' => $data->isNegotiable,
                'discloses_active_tenancy' => $data->disclosesActiveTenancy,
                'tenancy_disclosure_summary' => $data->tenancyDisclosureSummary,
                'review_status' => $reviewStatus,
                'publication_status' => PublicationStatus::Draft,
                'version' => 1,
            ]);
        });

        if ($previousPrice !== null && bccomp($previousPrice, $saved->asking_price, 2) !== 0) {
            ListingPriceUpdated::dispatch((int) $saved->getKey(), (int) $property->getKey(), $previousPrice, $saved->asking_price);
        }

        return $saved;
    }

    private function validatePayload(SaveListingData $data): void
    {
        if (bccomp($data->askingPrice, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Asking price must be positive.');
        }

        if ($data->offerType === OfferType::Rent) {
            if ($data->rentPeriod === null || $data->acceptsInstallments) {
                throw new InvalidArgumentException('Rent listings require a rent period and cannot accept installments.');
            }
        } else {
            if (! $data->acceptsCash && ! $data->acceptsInstallments) {
                throw new InvalidArgumentException('Sale listings must accept cash, installments, or both.');
            }

            if ($data->cashPrice !== null && bccomp($data->cashPrice, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Cash price must be positive.');
            }
        }

        if ($data->disclosesActiveTenancy && blank($data->tenancyDisclosureSummary)) {
            throw new InvalidArgumentException('Tenancy disclosure summary is required when disclosing active tenancy.');
        }
    }
}
