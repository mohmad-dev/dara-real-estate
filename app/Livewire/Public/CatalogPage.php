<?php

namespace App\Livewire\Public;

use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class CatalogPage extends Component
{
    use WithPagination;

    public string $section = 'sale';

    #[Url]
    public string $q = '';

    #[Url]
    public string $locationId = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $finishingStatus = '';

    #[Url]
    public string $minPrice = '';

    #[Url]
    public string $maxPrice = '';

    #[Url]
    public string $minArea = '';

    #[Url]
    public string $maxArea = '';

    #[Url]
    public string $sort = 'newest';

    public function mount(string $section = 'sale'): void
    {
        $this->section = in_array($section, ['sale', 'rent', 'installment'], true) ? $section : 'sale';
    }

    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['q', 'locationId', 'category', 'finishingStatus', 'minPrice', 'maxPrice', 'minArea', 'maxArea', 'sort']);
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Listing::query()
            ->publiclyVisible()
            ->with(['property.location', 'property.media', 'activeInstallmentPlans']);

        if ($this->section === 'installment') {
            $query->withActiveInstallments();
        } elseif ($this->section === 'rent') {
            $query->where('offer_type', OfferType::Rent->value);
        } else {
            $query->where('offer_type', OfferType::Sale->value);
        }

        if (trim($this->q) !== '') {
            $query->searchArabic($this->q);
        }

        if ($this->locationId !== '' && is_numeric($this->locationId)) {
            $locId = (int) $this->locationId;
            $query->whereHas('property', static fn (Builder $p) => $p->where('location_id', $locId));
        }

        if ($this->category !== '' && PropertyCategory::tryFrom($this->category) !== null) {
            $cat = $this->category;
            $query->whereHas('property', static fn (Builder $p) => $p->where('category', $cat));
        }

        if ($this->finishingStatus !== '' && FinishingStatus::tryFrom($this->finishingStatus) !== null) {
            $finishing = $this->finishingStatus;
            $query->whereHas('property', static fn (Builder $p) => $p->where('finishing_status', $finishing));
        }

        if ($this->minPrice !== '' && is_numeric($this->minPrice)) {
            $query->where('asking_price', '>=', number_format((float) $this->minPrice, 2, '.', ''));
        }

        if ($this->maxPrice !== '' && is_numeric($this->maxPrice)) {
            $query->where('asking_price', '<=', number_format((float) $this->maxPrice, 2, '.', ''));
        }

        if ($this->minArea !== '' && is_numeric($this->minArea)) {
            $minArea = number_format((float) $this->minArea, 2, '.', '');
            $query->whereHas('property', static fn (Builder $p) => $p->where('area_sqm', '>=', $minArea));
        }

        if ($this->maxArea !== '' && is_numeric($this->maxArea)) {
            $maxArea = number_format((float) $this->maxArea, 2, '.', '');
            $query->whereHas('property', static fn (Builder $p) => $p->where('area_sqm', '<=', $maxArea));
        }

        match ($this->sort) {
            'price_asc' => $query->orderBy('asking_price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('asking_price')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $listings = $query->paginate(12);

        $title = match ($this->section) {
            'rent' => __('public.seo.rent_title'),
            'installment' => __('public.seo.installment_title'),
            default => __('public.seo.sale_title'),
        };

        $heading = match ($this->section) {
            'rent' => __('public.catalog.rent_heading'),
            'installment' => __('public.catalog.installment_heading'),
            default => __('public.catalog.sale_heading'),
        };

        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name_ar')
            ->pluck('name_ar', 'id')
            ->all();

        return view('livewire.public.catalog-page', [
            'listings' => $listings,
            'heading' => $heading,
            'locations' => $locations,
            'categories' => PropertyCategory::options(),
            'finishingStatuses' => FinishingStatus::options(),
        ])
            ->title($title)
            ->layoutData([
                'canonicalUrl' => route('public.'.$this->section),
            ]);
    }
}
