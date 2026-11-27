<?php

namespace App\Livewire\Owners;

use App\Domains\Owners\Actions\ResolveOwnerPortalTokenAction;
use App\Domains\Owners\Actions\RevokeOwnerPortalTokenAction;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Properties\Actions\AuthenticateOwnerPortalAction;
use App\Domains\Properties\Actions\SubmitOwnerChangeRequestAction;
use App\Domains\Properties\Data\AuthenticateOwnerPortalData;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Reports\Queries\OwnerPortalDashboardQuery;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class OwnerPortalPage extends Component
{
    private const SESSION_KEY = 'owner_portal_token';

    public string $ownerPhone = '';

    public string $referenceCode = '';

    public string $selectedPropertyCode = '';

    public string $requestType = 'price_change';

    public string $offerType = '';

    public string $newAskingPrice = '';

    public string $requestNotes = '';

    public ?string $lastTrackingCode = null;

    public ?string $statusMessage = null;

    public function login(AuthenticateOwnerPortalAction $action): void
    {
        $this->resetErrorBag();
        $this->statusMessage = null;

        if (! PublicFormRateLimiter::attempt('web_owner_portal_login', request()->ip(), 10, 60)) {
            $this->addError('referenceCode', __('api.rate_limited'));

            return;
        }

        $validated = $this->validate([
            'ownerPhone' => ['required', 'string', 'min:8', 'max:32'],
            'referenceCode' => ['required', 'string', 'min:3', 'max:40'],
        ]);

        try {
            $session = $action->execute(new AuthenticateOwnerPortalData(
                ownerPhone: (string) $validated['ownerPhone'],
                referenceCode: (string) $validated['referenceCode'],
                deviceName: 'web-portal',
            ));
        } catch (InvalidArgumentException) {
            $this->addError('referenceCode', __('owners.portal.invalid_credentials'));

            return;
        }

        session()->put(self::SESSION_KEY, $session->plainToken);
        $this->ownerPhone = '';
        $this->referenceCode = '';
    }

    public function submitChangeRequest(
        ResolveOwnerPortalTokenAction $resolver,
        SubmitOwnerChangeRequestAction $action,
    ): void {
        $this->resetErrorBag();
        $this->lastTrackingCode = null;
        $this->statusMessage = null;

        $token = session()->get(self::SESSION_KEY);
        $owner = $resolver->execute(is_string($token) ? $token : null);

        if ($owner === null) {
            session()->forget(self::SESSION_KEY);
            $this->addError('selectedPropertyCode', __('api.owner_portal_unauthenticated'));

            return;
        }

        $allowedTypes = array_values(array_filter(
            array_map(static fn (OwnerRequestType $type): string => $type->value, OwnerRequestType::cases()),
            static fn (string $value): bool => $value !== OwnerRequestType::NewSubmission->value,
        ));

        $validated = $this->validate([
            'selectedPropertyCode' => ['required', 'string', 'min:3', 'max:40'],
            'requestType' => ['required', Rule::in($allowedTypes)],
            'offerType' => ['nullable', Rule::in(array_map(static fn (OfferType $type): string => $type->value, OfferType::cases()))],
            'newAskingPrice' => ['nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'requestNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $ownerRequest = $action->execute(new SubmitOwnerChangeRequestData(
                ownerPhone: (string) $owner->phone_encrypted,
                propertyCode: (string) $validated['selectedPropertyCode'],
                requestType: OwnerRequestType::from((string) $validated['requestType']),
                newAskingPrice: filled($validated['newAskingPrice'] ?? null)
                    ? number_format((float) $validated['newAskingPrice'], 2, '.', '')
                    : null,
                offerType: filled($validated['offerType'] ?? null)
                    ? OfferType::from((string) $validated['offerType'])
                    : null,
                notes: filled($validated['requestNotes'] ?? null) ? (string) $validated['requestNotes'] : null,
            ));
        } catch (InvalidArgumentException) {
            $this->addError('selectedPropertyCode', __('owners.public.request.validation_error'));

            return;
        }

        $this->lastTrackingCode = $ownerRequest->tracking_code;
        $this->statusMessage = __('owners.portal.request_submitted', ['code' => $ownerRequest->tracking_code]);
        $this->newAskingPrice = '';
        $this->requestNotes = '';
    }

    public function logout(RevokeOwnerPortalTokenAction $action): void
    {
        $token = session()->get(self::SESSION_KEY);
        if (is_string($token)) {
            $action->execute($token);
        }

        session()->forget(self::SESSION_KEY);
        $this->lastTrackingCode = null;
        $this->statusMessage = null;
    }

    public function render(
        ResolveOwnerPortalTokenAction $resolver,
        OwnerPortalDashboardQuery $query,
    ): View {
        $token = session()->get(self::SESSION_KEY);
        $owner = $resolver->execute(is_string($token) ? $token : null);

        if ($owner === null && is_string($token)) {
            session()->forget(self::SESSION_KEY);
        }

        $dashboard = $owner !== null ? $query->execute($owner) : null;

        if ($dashboard !== null && $this->selectedPropertyCode === '' && $dashboard->properties !== []) {
            $this->selectedPropertyCode = $dashboard->properties[0]->code;
        }

        $requestTypes = [];
        foreach (OwnerRequestType::cases() as $type) {
            if ($type === OwnerRequestType::NewSubmission) {
                continue;
            }
            $requestTypes[$type->value] = $type->label();
        }

        return view('livewire.owners.owner-portal-page', [
            'dashboard' => $dashboard,
            'requestTypes' => $requestTypes,
            'offerTypes' => OfferType::cases(),
        ])->layoutData([
            'title' => __('owners.portal.title').' | '.__('navigation.brand_name'),
        ]);
    }
}
