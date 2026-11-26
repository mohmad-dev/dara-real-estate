<?php

namespace App\Livewire\Public;

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryType;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class ContactCallbackPage extends Component
{
    public string $customerName = '';

    public string $customerPhone = '';

    public string $preferredContactChannel = ContactChannel::Phone->value;

    public string $message = '';

    public bool $contactConsentGranted = false;

    public bool $marketingConsentGranted = false;

    public bool $submitted = false;

    public function submit(CreateInquiryAction $action): void
    {
        if (! PublicFormRateLimiter::attempt(
            'contact_callback',
            request()->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            60,
        )) {
            $this->addError('customerPhone', __('public.rate_limited'));

            return;
        }

        $validated = $this->validate([
            'customerName' => ['required', 'string', 'min:3', 'max:200'],
            'customerPhone' => ['required', 'string', 'min:8', 'max:32'],
            'preferredContactChannel' => ['required', Rule::enum(ContactChannel::class)],
            'message' => ['nullable', 'string', 'max:2000'],
            'contactConsentGranted' => ['accepted'],
            'marketingConsentGranted' => ['boolean'],
        ]);

        try {
            $action->execute(new CreateInquiryData(
                customerName: (string) $validated['customerName'],
                customerPhone: (string) $validated['customerPhone'],
                inquiryType: InquiryType::CallbackRequest,
                message: filled($validated['message'] ?? null) ? (string) $validated['message'] : null,
                preferredContactChannel: ContactChannel::from((string) $validated['preferredContactChannel']),
                source: CustomerSource::WebsiteCallback,
                captureConsents: true,
                contactConsentGranted: true,
                marketingConsentGranted: (bool) $validated['marketingConsentGranted'],
                sourceIp: request()->ip(),
            ));
        } catch (InvalidArgumentException) {
            $this->addError('customerPhone', __('owners.public.common.invalid_phone'));

            return;
        }

        $this->submitted = true;
        $this->reset(['customerName', 'customerPhone', 'message', 'contactConsentGranted', 'marketingConsentGranted']);
    }

    public function render(): View
    {
        return view('livewire.public.contact-callback-page', [
            'contactChannels' => ContactChannel::options(),
        ])
            ->title(__('public.seo.contact_title'))
            ->layoutData([
                'canonicalUrl' => route('public.contact'),
            ]);
    }
}
