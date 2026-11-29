<?php

namespace App\Livewire\Public;

use App\Domains\Properties\Actions\MatchListingsAction;
use App\Domains\Properties\Data\MatchedListingData;
use App\Domains\Properties\Data\MatchListingsData;
use App\Domains\Properties\Models\Location;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PropertyMatcherModal extends Component
{
    public int $step = 1;

    public string $goal = 'buy';

    public ?int $maxBudget = null;

    public ?int $locationId = null;

    /**
     * @var list<array{
     *     code: string,
     *     slug: string,
     *     offer_type: string,
     *     title_ar: string,
     *     location_name_ar: string,
     *     asking_price: float,
     *     area_sqm: float,
     *     cover_url: ?string,
     *     match_percent: int,
     *     is_exact: bool,
     *     reasons: list<string>,
     *     detail_url: string,
     *     map_url: string
     * }>
     */
    public array $results = [];

    public bool $hasExactMatch = true;

    public string $whatsappUrl = '';

    public function chooseGoal(string $goal): void
    {
        if ($goal === 'sell') {
            $this->redirectRoute('owners.portal');

            return;
        }

        $this->goal = in_array($goal, ['buy', 'installment', 'rent'], true) ? $goal : 'buy';
        $this->step = 2;
    }

    public function chooseBudget(?int $maxBudget): void
    {
        $this->maxBudget = $maxBudget;
        $this->step = 3;
    }

    public function chooseLocation(?int $locationId): void
    {
        $this->locationId = $locationId;

        $matches = app(MatchListingsAction::class)->execute(new MatchListingsData(
            goal: $this->goal,
            maxBudget: $this->maxBudget,
            locationId: $this->locationId,
            limit: 3,
        ));

        $this->hasExactMatch = collect($matches)->contains(static fn (MatchedListingData $m): bool => $m->isExact);
        $this->whatsappUrl = MatchListingsAction::buildWhatsappUrl($matches);

        $this->results = array_map(static function (MatchedListingData $m): array {
            $listing = $m->listing;
            $property = $listing->property;
            $coverUrl = $property->getFirstMedia('public_photos')?->getUrl('card');

            return [
                'code' => $property->code,
                'slug' => $property->slug,
                'offer_type' => $listing->offer_type->value,
                'title_ar' => $property->title_ar,
                'location_name_ar' => $property->location->name_ar,
                'asking_price' => (float) $listing->asking_price,
                'area_sqm' => (float) $property->area_sqm,
                'cover_url' => $coverUrl,
                'match_percent' => $m->matchPercent,
                'is_exact' => $m->isExact,
                'reasons' => $m->reasons,
                'detail_url' => route('public.listing.show', [
                    'offerType' => $listing->offer_type->value,
                    'code' => $property->code,
                    'slug' => $property->slug,
                ]),
                'map_url' => route('public.map', ['focus' => $property->code]),
            ];
        }, $matches);

        $this->step = 4;
    }

    public function back(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function restart(): void
    {
        $this->step = 1;
        $this->goal = 'buy';
        $this->maxBudget = null;
        $this->locationId = null;
        $this->results = [];
        $this->hasExactMatch = true;
        $this->whatsappUrl = '';
    }

    public function render(): View
    {
        $locations = Location::query()
            ->active()
            ->orderBy('name_ar')
            ->limit(10)
            ->pluck('name_ar', 'id')
            ->all();

        $budgetOptions = $this->goal === 'rent'
            ? [
                ['value' => 10000, 'label' => __('public.matcher.budgets.rent_1')],
                ['value' => 20000, 'label' => __('public.matcher.budgets.rent_2')],
                ['value' => 35000, 'label' => __('public.matcher.budgets.rent_3')],
                ['value' => null, 'label' => __('public.matcher.budgets.any')],
            ]
            : [
                ['value' => 1500000, 'label' => __('public.matcher.budgets.sale_1')],
                ['value' => 2500000, 'label' => __('public.matcher.budgets.sale_2')],
                ['value' => 4000000, 'label' => __('public.matcher.budgets.sale_3')],
                ['value' => null, 'label' => __('public.matcher.budgets.any')],
            ];

        return view('livewire.public.property-matcher-modal', [
            'locations' => $locations,
            'budgetOptions' => $budgetOptions,
        ]);
    }
}
