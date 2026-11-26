<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\SaveInstallmentPlanData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class SaveInstallmentPlanAction
{
    public function execute(Listing $listing, SaveInstallmentPlanData $data, User $actor, ?InstallmentPlan $plan = null): InstallmentPlan
    {
        Gate::forUser($actor)->authorize('manage', $listing);

        if ($listing->offer_type !== OfferType::Sale) {
            throw new InvalidStatusTransitionException('Installment plans can only be attached to sale listings.');
        }

        if (bccomp($data->totalPrice, '0.00', 2) <= 0
            || bccomp($data->downPayment, '0.00', 2) < 0
            || bccomp($data->downPayment, $data->totalPrice, 2) > 0
            || $data->installmentsCount <= 0
            || bccomp($data->installmentAmount, '0.00', 2) < 0
            || bccomp($data->extraFees, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Invalid installment plan amounts.');
        }

        $remainingBalance = bcsub($data->totalPrice, $data->downPayment, 2);

        return DB::transaction(function () use ($listing, $data, $remainingBalance, $plan): InstallmentPlan {
            if ($data->isPrimary && $data->isActive) {
                InstallmentPlan::query()
                    ->where('listing_id', $listing->getKey())
                    ->when($plan !== null, static fn ($q) => $q->whereKeyNot($plan->getKey()))
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $attributes = [
                'listing_id' => $listing->getKey(),
                'listing_offer_type' => OfferType::Sale->value,
                'plan_name_ar' => $data->planNameAr,
                'is_primary' => $data->isPrimary,
                'is_active' => $data->isActive,
                'total_price' => $data->totalPrice,
                'down_payment' => $data->downPayment,
                'remaining_balance' => $remainingBalance,
                'installments_count' => $data->installmentsCount,
                'installment_amount' => $data->installmentAmount,
                'frequency' => $data->frequency,
                'extra_payments' => $data->extraPayments,
                'delivery_date' => $data->deliveryDate,
                'extra_fees' => $data->extraFees,
                'extra_fees_notes' => $data->extraFeesNotes,
                'developer_or_seller' => $data->developerOrSeller,
            ];

            if ($plan !== null) {
                $plan->update($attributes);
                $saved = $plan->refresh();
            } else {
                $saved = InstallmentPlan::create($attributes);
            }

            if (! $listing->accepts_installments) {
                $listing->forceFill(['accepts_installments' => true])->save();
            }

            return $saved;
        });
    }
}
