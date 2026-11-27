<?php

namespace App\Livewire\Owners;

use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Actions\SubmitPublicOwnerPropertyAction;
use App\Domains\Properties\Data\SubmitPublicOwnerPropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Models\Location;
use App\Support\ArabicNormalizer;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
class SubmitPropertyPage extends Component
{
    use WithFileUploads;

    public string $ownerName = '';

    public string $ownerPhone = '';

    public string $ownerSecondaryPhone = '';

    public string $ownerType = OwnerType::Individual->value;

    public string $locationId = '';

    public string $category = PropertyCategory::Apartment->value;

    public string $finishingStatus = FinishingStatus::SemiFinished->value;

    public string $areaSqm = '';

    public ?int $roomsCount = null;

    public ?int $bathroomsCount = null;

    public ?int $floorNumber = null;

    public ?int $totalFloors = null;

    public string $titleAr = '';

    public string $addressDetailsAr = '';

    public string $descriptionAr = '';

    public string $offerType = OfferType::Sale->value;

    public string $askingPrice = '';

    public string $rentPeriod = RentPeriod::Monthly->value;

    public bool $acceptsCash = true;

    public string $cashPrice = '';

    public bool $acceptsInstallments = false;

    public bool $isNegotiable = false;

    public bool $ownerConsentGranted = false;

    public bool $marketingConsentGranted = false;

    /**
     * @var array<int, TemporaryUploadedFile>
     */
    public array $photos = [];

    public ?string $submittedTrackingCode = null;

    public ?string $submittedPropertyCode = null;

    public function submit(SubmitPublicOwnerPropertyAction $action): void
    {
        $this->areaSqm = str_replace([',', '٬', ' '], '', ArabicNormalizer::digitsToAscii($this->areaSqm));
        $this->askingPrice = str_replace([',', '٬', ' '], '', ArabicNormalizer::digitsToAscii($this->askingPrice));
        $this->cashPrice = str_replace([',', '٬', ' '], '', ArabicNormalizer::digitsToAscii($this->cashPrice));
        $this->ownerPhone = ArabicNormalizer::digitsToAscii($this->ownerPhone);
        $this->ownerSecondaryPhone = ArabicNormalizer::digitsToAscii($this->ownerSecondaryPhone);

        if (! PublicFormRateLimiter::attempt(
            'owner_submit',
            request()->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            600,
        )) {
            $this->addError('ownerPhone', __('public.rate_limited'));

            return;
        }

        $validated = $this->validate([
            'ownerName' => ['required', 'string', 'min:3', 'max:200'],
            'ownerPhone' => ['required', 'string', 'min:8', 'max:32'],
            'ownerSecondaryPhone' => ['nullable', 'string', 'min:8', 'max:32'],
            'ownerType' => ['required', Rule::enum(OwnerType::class)],
            'locationId' => ['required', 'integer', 'exists:locations,id'],
            'category' => ['required', Rule::enum(PropertyCategory::class)],
            'finishingStatus' => ['required', Rule::enum(FinishingStatus::class)],
            'areaSqm' => ['required', 'numeric', 'min:10', 'max:100000'],
            'roomsCount' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathroomsCount' => ['nullable', 'integer', 'min:0', 'max:30'],
            'floorNumber' => ['nullable', 'integer', 'min:-5', 'max:100'],
            'totalFloors' => ['nullable', 'integer', 'min:1', 'max:100'],
            'titleAr' => ['required', 'string', 'min:5', 'max:200'],
            'addressDetailsAr' => ['nullable', 'string', 'max:500'],
            'descriptionAr' => ['nullable', 'string', 'max:3000'],
            'offerType' => ['required', Rule::enum(OfferType::class)],
            'askingPrice' => ['required', 'numeric', 'min:100'],
            'rentPeriod' => ['nullable', Rule::enum(RentPeriod::class)],
            'acceptsCash' => ['boolean'],
            'cashPrice' => ['nullable', 'numeric', 'min:100'],
            'acceptsInstallments' => ['boolean'],
            'isNegotiable' => ['boolean'],
            'ownerConsentGranted' => ['accepted'],
            'marketingConsentGranted' => ['boolean'],
            'photos' => ['array', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $offerTypeEnum = OfferType::from((string) $validated['offerType']);

        try {
            $request = $action->execute(new SubmitPublicOwnerPropertyData(
                ownerName: (string) $validated['ownerName'],
                ownerPhone: (string) $validated['ownerPhone'],
                locationId: (int) $validated['locationId'],
                category: PropertyCategory::from((string) $validated['category']),
                areaSqm: number_format((float) $validated['areaSqm'], 2, '.', ''),
                finishingStatus: FinishingStatus::from((string) $validated['finishingStatus']),
                titleAr: (string) $validated['titleAr'],
                offerType: $offerTypeEnum,
                askingPrice: number_format((float) $validated['askingPrice'], 2, '.', ''),
                ownerType: OwnerType::from((string) $validated['ownerType']),
                ownerSecondaryPhone: filled($validated['ownerSecondaryPhone'] ?? null) ? (string) $validated['ownerSecondaryPhone'] : null,
                descriptionAr: filled($validated['descriptionAr'] ?? null) ? (string) $validated['descriptionAr'] : null,
                addressDetailsAr: filled($validated['addressDetailsAr'] ?? null) ? (string) $validated['addressDetailsAr'] : null,
                roomsCount: $validated['roomsCount'] ?? null,
                bathroomsCount: $validated['bathroomsCount'] ?? null,
                floorNumber: $validated['floorNumber'] ?? null,
                totalFloors: $validated['totalFloors'] ?? null,
                rentPeriod: $offerTypeEnum === OfferType::Rent
                    ? RentPeriod::from((string) ($validated['rentPeriod'] ?: RentPeriod::Monthly->value))
                    : null,
                acceptsCash: $offerTypeEnum === OfferType::Sale ? (bool) $validated['acceptsCash'] : true,
                cashPrice: ($offerTypeEnum === OfferType::Sale && filled($validated['cashPrice'] ?? null))
                    ? number_format((float) $validated['cashPrice'], 2, '.', '')
                    : null,
                acceptsInstallments: $offerTypeEnum === OfferType::Sale && (bool) $validated['acceptsInstallments'],
                isNegotiable: (bool) $validated['isNegotiable'],
                ownerConsentGranted: true,
                marketingConsentGranted: (bool) $validated['marketingConsentGranted'],
                sourceIp: request()->ip(),
                photos: array_values($this->photos),
            ));
        } catch (InvalidArgumentException $e) {
            $field = str_contains($e->getMessage(), 'phone') ? 'ownerPhone' : 'askingPrice';
            $message = $field === 'ownerPhone'
                ? __('owners.public.common.invalid_phone')
                : __('owners.public.request.validation_error');

            $this->addError($field, $message);

            return;
        }

        $this->submittedTrackingCode = $request->tracking_code;
        $this->submittedPropertyCode = is_string($request->payload['property_code'] ?? null)
            ? $request->payload['property_code']
            : null;
        $this->resetExcept(['submittedTrackingCode', 'submittedPropertyCode']);
    }

    public function resetForm(): void
    {
        $this->reset();
    }

    public function render(): View
    {
        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name_ar')
            ->pluck('name_ar', 'id')
            ->all();

        return view('livewire.owners.submit-property-page', [
            'locations' => $locations,
            'ownerTypes' => OwnerType::options(),
            'categories' => PropertyCategory::options(),
            'finishingStatuses' => FinishingStatus::options(),
            'offerTypes' => OfferType::options(),
            'rentPeriods' => RentPeriod::options(),
        ])->title(__('owners.public.submit.title'));
    }
}
