<?php

namespace App\Livewire\Public;

use App\Domains\Properties\Models\Listing;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class FavoritesComparePage extends Component
{
    /**
     * @var list<int>
     */
    public array $favoriteIds = [];

    /**
     * @var list<int>
     */
    public array $compareIds = [];

    /**
     * @param  array<int, int|string>  $favoriteIds
     * @param  array<int, int|string>  $compareIds
     */
    public function syncSaved(array $favoriteIds, array $compareIds): void
    {
        $this->favoriteIds = array_slice(array_values(array_unique(array_map('intval', $favoriteIds))), 0, 20);
        $this->compareIds = array_slice(array_values(array_unique(array_map('intval', $compareIds))), 0, 3);
    }

    public function render(): View
    {
        $relations = ['property.location', 'property.media', 'activeInstallmentPlans'];

        $favoriteListings = $this->favoriteIds !== []
            ? Listing::query()->publiclyVisible()->whereIn('id', $this->favoriteIds)->with($relations)->get()
            : collect();

        $compareListings = $this->compareIds !== []
            ? Listing::query()->publiclyVisible()->whereIn('id', $this->compareIds)->with($relations)->get()
            : collect();

        return view('livewire.public.favorites-compare-page', [
            'favoriteListings' => $favoriteListings,
            'compareListings' => $compareListings,
        ])
            ->title(__('public.seo.favorites_title'))
            ->layoutData([
                'canonicalUrl' => route('public.favorites'),
            ]);
    }
}
