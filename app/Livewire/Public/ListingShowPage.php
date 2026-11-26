<?php

namespace App\Livewire\Public;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Models\Listing;
use App\Domains\Viewings\Actions\RequestViewingAction;
use App\Domains\Viewings\Data\RequestViewingData;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class ListingShowPage extends Component
{
    public int $listingId;

    public string $offerType = '';

    public string $code = '';

    public string $customerName = '';

    public string $customerPhone = '';

    public string $preferredDate = '';

    public string $preferredContactChannel = ContactChannel::Phone->value;

    public string $message = '';

    public bool $contactConsentGranted = false;

    public bool $marketingConsentGranted = false;

    public bool $viewingSubmitted = false;

    public function mount(string $offerType, string $code, string $slug): void
    {
        $normalizedCode = trim(strtoupper($code));

        /** @var ?Listing $listing */
        $listing = Listing::query()
            ->publiclyVisible()
            ->where('offer_type', $offerType)
            ->whereHas('property', static fn (Builder $q) => $q->where('code', $normalizedCode))
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans'])
            ->first();

        if ($listing === null) {
            abort(404);
        }

        if ($slug !== $listing->property->slug) {
            $this->redirectRoute('public.listing.show', [
                'offerType' => $listing->offer_type->value,
                'code' => $listing->property->code,
                'slug' => $listing->property->slug,
            ]);

            return;
        }

        $this->listingId = $listing->id;
        $this->offerType = $listing->offer_type->value;
        $this->code = $listing->property->code;
    }

    public function submitViewing(RequestViewingAction $action): void
    {
        if (! PublicFormRateLimiter::attempt(
            'viewing_request',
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
            'preferredDate' => ['nullable', 'date'],
            'preferredContactChannel' => ['required', Rule::enum(ContactChannel::class)],
            'message' => ['nullable', 'string', 'max:1500'],
            'contactConsentGranted' => ['accepted'],
            'marketingConsentGranted' => ['boolean'],
        ]);

        /** @var Listing $listing */
        $listing = Listing::query()->publiclyVisible()->with('property')->findOrFail($this->listingId);

        try {
            $action->execute(new RequestViewingData(
                propertyId: $listing->property_id,
                customerName: (string) $validated['customerName'],
                customerPhone: (string) $validated['customerPhone'],
                listingId: $listing->id,
                preferredDate: filled($validated['preferredDate'] ?? null) ? (string) $validated['preferredDate'] : null,
                message: filled($validated['message'] ?? null) ? (string) $validated['message'] : null,
                preferredContactChannel: ContactChannel::from((string) $validated['preferredContactChannel']),
                contactConsentGranted: true,
                marketingConsentGranted: (bool) $validated['marketingConsentGranted'],
                sourceIp: request()->ip(),
            ));
        } catch (ViewingBlockedByAvailabilityException) {
            $this->addError('customerName', __('public.detail.reserved_notice_body'));

            return;
        } catch (InvalidArgumentException) {
            $this->addError('customerPhone', __('owners.public.common.invalid_phone'));

            return;
        }

        $this->viewingSubmitted = true;
        $this->reset(['customerName', 'customerPhone', 'preferredDate', 'message', 'contactConsentGranted', 'marketingConsentGranted']);
    }

    public function render(): View
    {
        /** @var Listing $listing */
        $listing = Listing::query()
            ->publiclyVisible()
            ->with(['property.location', 'property.project', 'property.media', 'activeInstallmentPlans'])
            ->findOrFail($this->listingId);

        $property = $listing->property;
        $isReserved = $property->availability_status === AvailabilityStatus::Reserved;
        $isRentedDisclosed = $property->availability_status === AvailabilityStatus::Rented && $listing->discloses_active_tenancy;
        $publicPhotos = $property->getMedia('public_photos');
        $installmentPlans = $listing->offer_type === OfferType::Sale ? $listing->activeInstallmentPlans : collect();

        $similarListings = Listing::query()
            ->publiclyVisible()
            ->whereKeyNot($listing->id)
            ->where('offer_type', $listing->offer_type->value)
            ->whereHas('property', static function (Builder $q) use ($property): void {
                $q->where('location_id', $property->location_id)
                    ->orWhere('category', $property->category->value);
            })
            ->with(['property.location', 'property.media', 'activeInstallmentPlans'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $canonicalUrl = route('public.listing.show', [
            'offerType' => $listing->offer_type->value,
            'code' => $property->code,
            'slug' => $property->slug,
        ]);

        $whatsappDigits = preg_replace('/\D+/', '', (string) config('brokerage.whatsapp_number', '201000000000'));
        $whatsappMessage = __('public.detail.whatsapp_prefill', [
            'code' => $property->code,
            'title' => $property->title_ar,
            'price' => number_format((float) $listing->asking_price),
        ]);
        $whatsappUrl = 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($whatsappMessage);

        $jsonLd = (string) json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title_ar,
            'description' => $property->description_ar ?? $property->title_ar,
            'url' => $canonicalUrl,
            'offers' => [
                '@type' => 'Offer',
                'price' => $listing->asking_price,
                'priceCurrency' => 'EGP',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return view('livewire.public.listing-show-page', [
            'listing' => $listing,
            'property' => $property,
            'isReserved' => $isReserved,
            'isRentedDisclosed' => $isRentedDisclosed,
            'publicPhotos' => $publicPhotos,
            'installmentPlans' => $installmentPlans,
            'similarListings' => $similarListings,
            'whatsappUrl' => $whatsappUrl,
            'contactChannels' => ContactChannel::options(),
        ])
            ->title($property->title_ar.' — '.$property->code)
            ->layoutData([
                'metaDescription' => mb_substr(strip_tags((string) ($property->description_ar ?: $property->title_ar)), 0, 155),
                'canonicalUrl' => $canonicalUrl,
                'jsonLd' => $jsonLd,
            ]);
    }
}
