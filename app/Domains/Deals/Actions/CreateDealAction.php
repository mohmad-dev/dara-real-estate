<?php

namespace App\Domains\Deals\Actions;

use App\Domains\Customers\Models\Customer;
use App\Domains\Deals\Data\CreateDealData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Events\DealCreated;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Support\CommissionSnapshotCalculator;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Models\User;
use App\Support\DealCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateDealAction
{
    public function execute(CreateDealData $data, User $actor): Deal
    {
        Gate::forUser($actor)->authorize('create', Deal::class);

        /** @var Property $property */
        $property = Property::query()->findOrFail($data->propertyId);

        /** @var Listing $listing */
        $listing = Listing::query()->findOrFail($data->listingId);

        if ($listing->property_id !== $property->getKey()) {
            throw new InvalidArgumentException('Listing does not belong to the specified property.');
        }

        if ($property->review_status !== ReviewStatus::Approved || $listing->review_status !== ReviewStatus::Approved) {
            throw new InvalidArgumentException('Both property and listing must be approved before creating a deal.');
        }

        if ($property->availability_status === AvailabilityStatus::Sold) {
            throw new InvalidArgumentException('Cannot create a deal for a sold property.');
        }

        $this->validatePaymentMode($data, $listing);

        Customer::query()->findOrFail($data->customerId);
        User::query()->findOrFail($data->assignedAgentId);

        if ($data->agreedPrice !== null && bccomp($data->agreedPrice, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Agreed price must be positive.');
        }

        $basePrice = $data->agreedPrice ?? $listing->asking_price;

        $deal = DB::transaction(function () use ($data, $property, $listing, $basePrice): Deal {
            $snapshotBundle = CommissionSnapshotCalculator::buildInitialSnapshot(
                property: $property,
                listing: $listing,
                assignedAgentId: $data->assignedAgentId,
                basePrice: $basePrice,
                explicitAgreementId: $data->commissionAgreementId,
            );

            return Deal::create([
                'code' => DealCodeGenerator::next(),
                'property_id' => $property->getKey(),
                'listing_id' => $listing->getKey(),
                'installment_plan_id' => $data->installmentPlanId,
                'owner_id' => $property->owner_id,
                'customer_id' => $data->customerId,
                'assigned_agent_id' => $data->assignedAgentId,
                'external_broker_id' => $property->external_broker_id,
                'payment_mode' => $data->paymentMode,
                'pipeline_status' => DealStatus::New,
                'agreed_price' => $data->agreedPrice,
                'commission_agreement_id' => $snapshotBundle['agreement_id'],
                'commission_snapshot' => $snapshotBundle['snapshot'],
                'version' => 1,
            ]);
        });

        DealCreated::dispatch(
            (int) $deal->getKey(),
            $deal->code,
            $deal->property_id,
            $deal->customer_id,
        );

        return $deal;
    }

    private function validatePaymentMode(CreateDealData $data, Listing $listing): void
    {
        if ($listing->offer_type === OfferType::Rent) {
            if ($data->paymentMode !== PaymentMode::Rent || $data->installmentPlanId !== null) {
                throw new InvalidArgumentException('Rent listings only support rent payment mode without installment plans.');
            }

            return;
        }

        if ($data->paymentMode === PaymentMode::Rent) {
            throw new InvalidArgumentException('Sale listings do not support rent payment mode.');
        }

        if ($data->paymentMode === PaymentMode::Installment && $data->installmentPlanId !== null) {
            /** @var InstallmentPlan $plan */
            $plan = InstallmentPlan::query()->findOrFail($data->installmentPlanId);
            if ($plan->listing_id !== $listing->getKey()) {
                throw new InvalidArgumentException('Installment plan does not belong to the selected listing.');
            }
        }
    }
}
