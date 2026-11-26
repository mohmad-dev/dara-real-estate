<div
    x-init="
        $wire.syncSaved(favorites, compare);
        window.addEventListener('brokerage-saved-updated', () => $wire.syncSaved(favorites, compare));
    "
    class="space-y-8"
>
    <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="heading-3 text-[#0E1111]">{{ __('public.favorites.heading') }}</h1>
            <button
                type="button"
                @click="
                    favorites = [];
                    compare = [];
                    localStorage.removeItem('brokerage_favorites');
                    localStorage.removeItem('brokerage_compare');
                    $wire.syncSaved([], []);
                "
                class="min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-4 py-2 button-xsm text-[#0E1111] transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#EFECE5] active:scale-[0.98]"
            >
                {{ __('public.favorites.clear_all') }}
            </button>
        </div>
        <p class="body-6 text-stone-600">{{ __('public.favorites.subtitle') }}</p>
    </section>

    @if ($compareListings->isNotEmpty())
        <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 space-y-4">
            <h2 class="heading-6 text-[#0E1111]">{{ __('public.favorites.compare_title') }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#EFECE5] caption-2">
                    <thead class="bg-[#F7F5F0]">
                        <tr>
                            <th class="px-4 py-3 text-start caption-3 text-stone-600">{{ __('public.detail.specs_title') }}</th>
                            @foreach ($compareListings as $item)
                                <th class="px-4 py-3 text-start title-4 text-[#0E1111]">
                                    {{ $item->property->title_ar }}
                                    <span class="block font-mono caption-4 text-stone-500" dir="ltr">{{ $item->property->code }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5]">
                        <tr>
                            <td class="px-4 py-3 body-5 text-stone-600">{{ __('public.detail.total_price') }}</td>
                            @foreach ($compareListings as $item)
                                <td class="px-4 py-3 font-mono body-4 text-[#0D4A3E]">{{ number_format((float) $item->asking_price) }} {{ __('public.card.egp') }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="px-4 py-3 body-5 text-stone-600">{{ __('public.detail.location_label') }}</td>
                            @foreach ($compareListings as $item)
                                <td class="px-4 py-3">{{ $item->property->location->name_ar }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="px-4 py-3 body-5 text-stone-600">{{ __('public.detail.area_label') }}</td>
                            @foreach ($compareListings as $item)
                                <td class="px-4 py-3">{{ number_format((float) $item->property->area_sqm) }} {{ __('public.card.area_unit') }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="px-4 py-3 body-5 text-stone-600">{{ __('public.detail.finishing_label') }}</td>
                            @foreach ($compareListings as $item)
                                <td class="px-4 py-3">{{ $item->property->finishing_status->label() }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="space-y-4">
        <h2 class="heading-5 text-[#0E1111]">{{ __('public.favorites.saved_list_title') }}</h2>
        @if ($favoriteListings->isEmpty())
            <div class="rounded-3xl border border-[#E4DFD5] bg-white p-8 sm:p-12 text-center space-y-4">
                <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EFECE5] text-[#A67C46]">
                    <x-public.icon name="heart" class="h-6 w-6" />
                </div>
                <h3 class="heading-6 text-[#0E1111]">{{ __('public.favorites.empty_title') }}</h3>
                <p class="body-6 text-stone-600">{{ __('public.favorites.empty_body') }}</p>
                <div class="pt-2">
                    <a
                        href="{{ route('public.sale') }}"
                        class="inline-flex min-h-11 items-center rounded-xl bg-[#0D4A3E] px-5 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98]"
                    >
                        {{ __('public.favorites.browse_sale') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($favoriteListings as $listing)
                    <x-public.listing-card :listing="$listing" :key="'fav-'.$listing->id" />
                @endforeach
            </div>
        @endif
    </section>
</div>
