<div x-data="{ viewMode: 'grid' }" class="space-y-8">
    <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <h1 class="heading-3 text-[#0E1111]">{{ $heading }}</h1>
                <p class="caption-2 text-stone-500">{{ __('public.catalog.results_count', ['count' => $listings->total()]) }}</p>
            </div>

            <div class="inline-flex items-center gap-1 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-1">
                <button
                    type="button"
                    @click="viewMode = 'grid'"
                    :class="viewMode === 'grid' ? 'bg-[#0E1111] text-white' : 'text-stone-700 hover:text-[#0E1111]'"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 py-1.5 caption-4 transition duration-300"
                >
                    <x-public.icon name="squares-four" class="h-4 w-4" />
                    <span>{{ __('public.catalog.view_grid') }}</span>
                </button>
                <button
                    type="button"
                    @click="viewMode = 'list'"
                    :class="viewMode === 'list' ? 'bg-[#0E1111] text-white' : 'text-stone-700 hover:text-[#0E1111]'"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 py-1.5 caption-4 transition duration-300"
                >
                    <x-public.icon name="list" class="h-4 w-4" />
                    <span>{{ __('public.catalog.view_list') }}</span>
                </button>
            </div>
        </div>

        <div class="grid gap-4 rounded-2xl border border-[#E4DFD5] bg-[#F7F5F0] p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="filter-q" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.keyword') }}</label>
                <input
                    id="filter-q"
                    type="text"
                    wire:model.live.debounce.300ms="q"
                    placeholder="{{ __('public.home.search_placeholder') }}"
                    class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3.5 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                >
            </div>

            <div>
                <label for="filter-location" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.location') }}</label>
                <select
                    id="filter-location"
                    wire:model.live="locationId"
                    class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                >
                    <option value="">{{ __('public.catalog.filters.all_locations') }}</option>
                    @foreach ($locations as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-category" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.category') }}</label>
                <select
                    id="filter-category"
                    wire:model.live="category"
                    class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                >
                    <option value="">{{ __('public.catalog.filters.all_categories') }}</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-finishing" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.finishing') }}</label>
                <select
                    id="filter-finishing"
                    wire:model.live="finishingStatus"
                    class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                >
                    <option value="">{{ __('public.catalog.filters.all_finishing') }}</option>
                    @foreach ($finishingStatuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="filter-min-price" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.min_price') }}</label>
                    <input id="filter-min-price" type="number" wire:model.live.debounce.400ms="minPrice" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                </div>
                <div>
                    <label for="filter-max-price" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.max_price') }}</label>
                    <input id="filter-max-price" type="number" wire:model.live.debounce.400ms="maxPrice" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="filter-min-area" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.min_area') }}</label>
                    <input id="filter-min-area" type="number" wire:model.live.debounce.400ms="minArea" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                </div>
                <div>
                    <label for="filter-max-area" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.max_area') }}</label>
                    <input id="filter-max-area" type="number" wire:model.live.debounce.400ms="maxArea" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                </div>
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label for="filter-sort" class="block caption-3 text-stone-700">{{ __('public.catalog.filters.sort') }}</label>
                    <select id="filter-sort" wire:model.live="sort" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                        <option value="newest">{{ __('public.catalog.filters.sort_newest') }}</option>
                        <option value="price_asc">{{ __('public.catalog.filters.sort_price_asc') }}</option>
                        <option value="price_desc">{{ __('public.catalog.filters.sort_price_desc') }}</option>
                    </select>
                </div>
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="min-h-11 rounded-xl border border-[#E4DFD5] bg-white px-3 py-2 button-xsm text-[#0E1111] transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#EFECE5] active:scale-[0.98]"
                >
                    {{ __('public.catalog.filters.reset') }}
                </button>
            </div>
        </div>

        {{-- Dismissible Active Filter Chips --}}
        @php
            $activeChips = [];
            if (trim($q) !== '') {
                $activeChips[] = ['prop' => 'q', 'label' => $q];
            }
            if ($locationId !== '' && isset($locations[(int) $locationId])) {
                $activeChips[] = ['prop' => 'locationId', 'label' => $locations[(int) $locationId]];
            }
            if ($category !== '' && isset($categories[$category])) {
                $activeChips[] = ['prop' => 'category', 'label' => $categories[$category]];
            }
            if ($finishingStatus !== '' && isset($finishingStatuses[$finishingStatus])) {
                $activeChips[] = ['prop' => 'finishingStatus', 'label' => $finishingStatuses[$finishingStatus]];
            }
            if ($minPrice !== '') {
                $activeChips[] = ['prop' => 'minPrice', 'label' => __('public.catalog.filters.min_price').': '.number_format((float) $minPrice)];
            }
            if ($maxPrice !== '') {
                $activeChips[] = ['prop' => 'maxPrice', 'label' => __('public.catalog.filters.max_price').': '.number_format((float) $maxPrice)];
            }
        @endphp

        @if ($activeChips !== [])
            <div class="flex flex-wrap items-center gap-2">
                <span class="caption-4 text-stone-500">{{ __('public.catalog.active_filters') }}</span>
                @foreach ($activeChips as $chip)
                    <button
                        type="button"
                        wire:click="$set('{{ $chip['prop'] }}', '')"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#0D4A3E]/30 bg-[#0D4A3E]/10 px-3 py-1 caption-4 text-[#0D4A3E] hover:bg-[#0D4A3E] hover:text-white transition"
                    >
                        <span>{{ $chip['label'] }}</span>
                        <x-public.icon name="x" class="h-3.5 w-3.5" />
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Skeleton Loader During Livewire Filter Updates --}}
    <div wire:loading.grid class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @for ($i = 0; $i < 3; $i++)
            <div class="animate-pulse rounded-2xl border border-[#E4DFD5] bg-white p-2 space-y-4">
                <div class="aspect-[4/3] w-full rounded-xl bg-[#EFECE5]"></div>
                <div class="space-y-3 p-3">
                    <div class="h-3 w-1/3 rounded bg-[#EFECE5]"></div>
                    <div class="h-5 w-4/5 rounded bg-[#EFECE5]"></div>
                    <div class="h-6 w-1/2 rounded bg-[#EFECE5]"></div>
                    <div class="h-11 w-full rounded-xl bg-[#EFECE5]"></div>
                </div>
            </div>
        @endfor
    </div>

    <div wire:loading.remove>
        @if ($listings->isEmpty())
            <section class="rounded-3xl border border-[#E4DFD5] bg-white p-8 sm:p-12 text-center space-y-4">
                <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EFECE5] text-[#0D4A3E]">
                    <x-public.icon name="magnifying-glass" class="h-6 w-6" />
                </div>
                <h2 class="heading-6 text-[#0E1111]">{{ __('public.catalog.empty_title') }}</h2>
                <p class="mx-auto max-w-lg body-6 text-stone-600">{{ __('public.catalog.empty_body') }}</p>
                <div class="pt-2">
                    <a
                        href="{{ route('public.contact') }}"
                        class="inline-flex min-h-11 items-center rounded-xl bg-[#0D4A3E] px-5 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98]"
                    >
                        {{ __('public.nav.contact') }}
                    </a>
                </div>
            </section>
        @else
            <div
                :class="viewMode === 'list' ? 'grid gap-6 grid-cols-1 md:grid-cols-2' : 'grid gap-6 sm:grid-cols-2 lg:grid-cols-3'"
            >
                @foreach ($listings as $listing)
                    <x-public.listing-card :listing="$listing" :key="'catalog-'.$listing->id" />
                @endforeach
            </div>

            <div class="pt-6">
                {{ $listings->links() }}
            </div>
        @endif
    </div>
</div>
