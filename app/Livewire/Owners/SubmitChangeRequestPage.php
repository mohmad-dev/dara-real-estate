<?php

namespace App\Livewire\Owners;

use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Actions\SubmitOwnerChangeRequestAction;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Enums\OfferType;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class SubmitChangeRequestPage extends Component
{
    public string $ownerPhone = '';

    public string $propertyCode = '';

    public string $requestType = OwnerRequestType::PriceChange->value;

    public string $offerType = '';

    public string $newAskingPrice = '';

    public string $newTitleAr = '';

    public string $newDescriptionAr = '';

    public string $notes = '';

    public ?string $submittedTrackingCode = null;

    public function submit(SubmitOwnerChangeRequestAction $action): void
    {
        if (! PublicFormRateLimiter::attempt(
            'owner_change_request',
            request()->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            600,
        )) {
            $this->addError('ownerPhone', __('public.rate_limited'));

            return;
        }

        $allowedTypes = [
            OwnerRequestType::PriceChange->value,
            OwnerRequestType::ReportSold->value,
            OwnerRequestType::ReportRented->value,
            OwnerRequestType::UpdateDetails->value,
            OwnerRequestType::RemoveListing->value,
        ];

        $validated = $this->validate([
            'ownerPhone' => ['required', 'string', 'min:8', 'max:32'],
            'propertyCode' => ['required', 'string', 'min:3', 'max:32'],
            'requestType' => ['required', Rule::in($allowedTypes)],
            'offerType' => ['nullable', Rule::enum(OfferType::class)],
            'newAskingPrice' => ['nullable', 'numeric', 'min:100'],
            'newTitleAr' => ['nullable', 'string', 'min:5', 'max:200'],
            'newDescriptionAr' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $request = $action->execute(new SubmitOwnerChangeRequestData(
                ownerPhone: (string) $validated['ownerPhone'],
                propertyCode: (string) $validated['propertyCode'],
                requestType: OwnerRequestType::from((string) $validated['requestType']),
                newAskingPrice: filled($validated['newAskingPrice'] ?? null)
                    ? number_format((float) $validated['newAskingPrice'], 2, '.', '')
                    : null,
                offerType: filled($validated['offerType'] ?? null)
                    ? OfferType::from((string) $validated['offerType'])
                    : null,
                newTitleAr: filled($validated['newTitleAr'] ?? null) ? (string) $validated['newTitleAr'] : null,
                newDescriptionAr: filled($validated['newDescriptionAr'] ?? null) ? (string) $validated['newDescriptionAr'] : null,
                notes: filled($validated['notes'] ?? null) ? (string) $validated['notes'] : null,
            ));
        } catch (InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'matching property')) {
                $this->addError('propertyCode', __('owners.public.request.not_matched'));
            } elseif (str_contains($e->getMessage(), 'phone')) {
                $this->addError('ownerPhone', __('owners.public.common.invalid_phone'));
            } else {
                $this->addError('requestType', __('owners.public.request.validation_error'));
            }

            return;
        }

        $this->submittedTrackingCode = $request->tracking_code;
        $this->resetExcept(['submittedTrackingCode']);
    }

    public function resetForm(): void
    {
        $this->reset();
    }

    public function render(): View
    {
        $changeTypes = [
            OwnerRequestType::PriceChange->value => OwnerRequestType::PriceChange->label(),
            OwnerRequestType::ReportSold->value => OwnerRequestType::ReportSold->label(),
            OwnerRequestType::ReportRented->value => OwnerRequestType::ReportRented->label(),
            OwnerRequestType::UpdateDetails->value => OwnerRequestType::UpdateDetails->label(),
            OwnerRequestType::RemoveListing->value => OwnerRequestType::RemoveListing->label(),
        ];

        return view('livewire.owners.submit-change-request-page', [
            'changeTypes' => $changeTypes,
            'offerTypes' => OfferType::options(),
        ])->title(__('owners.public.request.title'));
    }
}
