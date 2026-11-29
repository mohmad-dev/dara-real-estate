<?php

namespace App\Livewire\Public;

use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Models\InstallmentPlan;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class HomePage extends Component
{
    public string $searchSection = 'sale';

    public string $q = '';

    public string $locationId = '';

    public string $category = '';

    public function search(): void
    {
        $route = match ($this->searchSection) {
            'rent' => 'public.rent',
            'installment' => 'public.installment',
            default => 'public.sale',
        };

        $params = array_filter([
            'q' => trim($this->q) !== '' ? trim($this->q) : null,
            'locationId' => $this->locationId !== '' ? $this->locationId : null,
            'category' => $this->category !== '' ? $this->category : null,
        ], static fn (?string $value): bool => $value !== null);

        $this->redirectRoute($route, $params);
    }

    public function render(): View
    {
        $baseRelations = ['property.location', 'property.media', 'activeInstallmentPlans'];

        $saleListings = Listing::query()
            ->publiclyVisible()
            ->where('offer_type', OfferType::Sale->value)
            ->with($baseRelations)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $installmentListings = Listing::query()
            ->publiclyVisible()
            ->withActiveInstallments()
            ->with($baseRelations)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $rentListings = Listing::query()
            ->publiclyVisible()
            ->where('offer_type', OfferType::Rent->value)
            ->with($baseRelations)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $buildSummary = static function (): array {
            $locations = Location::query()
                ->where('is_active', true)
                ->orderBy('name_ar')
                ->pluck('name_ar', 'id')
                ->all();

            $allPublicListings = Listing::query()
                ->publiclyVisible()
                ->with('property:id,location_id')
                ->get(['id', 'property_id', 'offer_type', 'asking_price']);

            $publishedCount = $allPublicListings->count();
            $coveredLocationsCount = count($locations);
            $installmentPlansCount = InstallmentPlan::query()
                ->where('is_active', true)
                ->whereHas('listing', static fn ($q) => $q->publiclyVisible())
                ->count();

            $districtAssets = [
                'new-beni-suef' => 'images/editorial/prop-newbs-compound.jpg',
                'hay-el-zohour' => 'images/editorial/prop-zohour-apt.jpg',
                'corniche' => 'images/editorial/prop-corniche-furnished.jpg',
                'moqbel' => 'images/editorial/prop-moqbel-shop.jpg',
            ];

            $spotlightLocations = Location::query()
                ->where('is_active', true)
                ->whereIn('slug', array_keys($districtAssets))
                ->get();

            if ($spotlightLocations->count() < 4) {
                $spotlightLocations = Location::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->limit(4)
                    ->get();
            } else {
                $order = array_flip(array_keys($districtAssets));
                $spotlightLocations = $spotlightLocations->sortBy(static fn (Location $loc): int => $order[$loc->slug] ?? 99)->values();
            }

            $groupedListings = $allPublicListings->groupBy(static fn (Listing $listing): int => (int) $listing->property->location_id);

            $spotlightDistricts = [];
            foreach ($spotlightLocations as $loc) {
                $locListings = $groupedListings->get($loc->getKey(), collect());
                $minPrice = $locListings->min(static fn (Listing $listing): float => (float) $listing->asking_price);

                $spotlightDistricts[] = [
                    'id' => (int) $loc->getKey(),
                    'slug' => $loc->slug,
                    'name_ar' => $loc->name_ar,
                    'count' => $locListings->count(),
                    'min_price' => is_numeric($minPrice) ? (float) $minPrice : null,
                    'image' => '/'.ltrim($districtAssets[$loc->slug] ?? 'images/editorial/prop-newbs-compound.jpg', '/'),
                    'route' => route('public.sale', ['locationId' => $loc->getKey()], false),
                ];
            }

            return [
                'locations' => $locations,
                'publishedCount' => $publishedCount,
                'coveredLocationsCount' => $coveredLocationsCount,
                'installmentPlansCount' => $installmentPlansCount,
                'spotlightDistricts' => $spotlightDistricts,
            ];
        };

        $summary = app()->runningUnitTests()
            ? $buildSummary()
            : Cache::remember('public:home:summary:v2', 60, $buildSummary);

        $locations = $summary['locations'];
        $publishedCount = $summary['publishedCount'];
        $coveredLocationsCount = $summary['coveredLocationsCount'];
        $installmentPlansCount = $summary['installmentPlansCount'];
        $spotlightDistricts = $summary['spotlightDistricts'];

        /** @var ?Listing $featuredHeroListing */
        $featuredHeroListing = $saleListings->first()
            ?? $installmentListings->first()
            ?? $rentListings->first();

        $featuredCoverUrl = $featuredHeroListing?->property->getFirstMedia('public_photos')?->getUrl('card');

        $faqItems = __('public.home.faq.items');
        $faqEntities = [];
        if (is_array($faqItems)) {
            foreach ($faqItems as $item) {
                if (is_array($item) && isset($item['q'], $item['a'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => (string) $item['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => (string) $item['a'],
                        ],
                    ];
                }
            }
        }

        $faqJsonLd = (string) json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqEntities,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return view('livewire.public.home-page', [
            'saleListings' => $saleListings,
            'installmentListings' => $installmentListings,
            'rentListings' => $rentListings,
            'locations' => $locations,
            'categories' => PropertyCategory::options(),
            'publishedCount' => $publishedCount,
            'coveredLocationsCount' => $coveredLocationsCount,
            'installmentPlansCount' => $installmentPlansCount,
            'spotlightDistricts' => $spotlightDistricts,
            'featuredHeroListing' => $featuredHeroListing,
        ])
            ->title(__('public.seo.home_title'))
            ->layoutData([
                'transparentHeroHeader' => true,
                'fullBleedMain' => true,
                'metaDescription' => __('public.seo.home_description'),
                'canonicalUrl' => route('public.home'),
                'ogImage' => $featuredCoverUrl,
                'jsonLd' => $faqJsonLd,
            ]);
    }
}
