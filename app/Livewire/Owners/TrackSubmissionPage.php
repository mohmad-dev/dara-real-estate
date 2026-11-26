<?php

namespace App\Livewire\Owners;

use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Models\Property;
use App\Support\PublicFormRateLimiter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
class TrackSubmissionPage extends Component
{
    #[Url(as: 'code')]
    public string $trackingCode = '';

    public bool $hasSearched = false;

    /**
     * @var ?array{
     *     tracking_code: string,
     *     status: string,
     *     status_label: string,
     *     request_type_label: string,
     *     property_code: ?string,
     *     submitted_at: string,
     *     reviewed_at: ?string,
     *     review_notes: ?string
     * }
     */
    public ?array $result = null;

    public function mount(): void
    {
        if (filled($this->trackingCode)) {
            $this->lookup();
        }
    }

    public function lookup(): void
    {
        if (! PublicFormRateLimiter::attempt('owner_track', request()->ip(), 15, 60)) {
            $this->addError('trackingCode', __('public.rate_limited'));

            return;
        }

        $validated = $this->validate([
            'trackingCode' => ['required', 'string', 'min:5', 'max:32'],
        ]);

        $code = trim(strtoupper((string) $validated['trackingCode']));
        $this->trackingCode = $code;
        $this->hasSearched = true;

        /** @var ?OwnerRequest $request */
        $request = OwnerRequest::query()
            ->where('tracking_code', $code)
            ->first();

        if ($request === null) {
            $this->result = null;

            return;
        }

        $propertyCode = Property::query()
            ->whereKey($request->property_id)
            ->value('code');

        $this->result = [
            'tracking_code' => $request->tracking_code,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'request_type_label' => $request->request_type->label(),
            'property_code' => is_string($propertyCode) ? $propertyCode : null,
            'submitted_at' => $request->created_at?->format('Y-m-d H:i') ?? '',
            'reviewed_at' => $request->reviewed_at?->format('Y-m-d H:i'),
            'review_notes' => $request->review_notes,
        ];
    }

    public function render(): View
    {
        return view('livewire.owners.track-submission-page')
            ->title(__('owners.public.track.title'));
    }
}
