<div>
    {{-- Band 1: Full-Bleed Architectural Hero + Command Search Console --}}
    <section class="relative overflow-hidden bg-[#0E1111] pt-28 pb-16 sm:pt-36 sm:pb-24 text-white">
        <img
            src="{{ asset('images/editorial/hero-nile-architecture.jpg') }}"
            alt="{{ __('navigation.brand_name') }}"
            class="absolute inset-0 h-full w-full object-cover opacity-45"
        >
        <div class="absolute inset-0 bg-[#0E1111]/55"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 space-y-10">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
                <div class="space-y-6 lg:col-span-8">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 caption-3 text-[#E6CFAF] backdrop-blur-sm">
                        <x-public.icon name="shield-check" class="h-4 w-4 text-[#BD9151]" />
                        <span>{{ __('public.home.eyebrow') }}</span>
                    </span>

                    <h1 class="heading-1 hero-heading-light max-w-[680px]">
                        <span class="block">{{ __('public.home.hero_title_line_1') }}</span>
                        <span class="block">{{ __('public.home.hero_title_line_2') }}</span>
                    </h1>

                    <p class="body-3 max-w-[640px] text-stone-200 leading-relaxed">
                        {{ __('public.home.hero_subtitle') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a
                            href="{{ route('public.sale') }}"
                            wire:navigate.hover
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#142E26] px-7 py-3 button-md text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#0D201A] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0E1111]"
                        >
                            <span>{{ __('public.home.hero_primary_cta') }}</span>
                            <x-public.icon name="arrow-left" class="h-4 w-4" />
                        </a>
                    </div>
                </div>

                {{-- Real Live Database Proof Rail --}}
                <dl class="grid grid-cols-3 gap-4 rounded-2xl border border-white/15 bg-[#0E1111]/70 p-5 backdrop-blur-md lg:col-span-4">
                    <div>
                        <dt class="caption-5 text-stone-300">{{ __('public.home.proof.published_units') }}</dt>
                        <dd class="mt-1 heading-4 font-mono text-white" dir="ltr">{{ $publishedCount }}</dd>
                    </div>
                    <div class="border-s border-white/15 ps-4">
                        <dt class="caption-5 text-stone-300">{{ __('public.home.proof.covered_areas') }}</dt>
                        <dd class="mt-1 heading-4 font-mono text-white" dir="ltr">{{ $coveredLocationsCount }}</dd>
                    </div>
                    <div class="border-s border-white/15 ps-4">
                        <dt class="caption-5 text-stone-300">{{ __('public.home.proof.installment_plans') }}</dt>
                        <dd class="mt-1 heading-4 font-mono text-[#E6CFAF]" dir="ltr">{{ $installmentPlansCount }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Integrated Command Search Console --}}
            <div class="rounded-3xl border border-white/15 bg-white p-4 sm:p-5 text-[#0E1111] shadow-2xl space-y-4">
                <form wire:submit="search" class="grid gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-2">
                        <label for="home-search-section" class="sr-only">{{ __('public.home.search_section') }}</label>
                        <select
                            id="home-search-section"
                            wire:model="searchSection"
                            class="block w-full min-h-12 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 body-4 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                        >
                            <option value="sale">{{ __('public.nav.sale') }}</option>
                            <option value="installment">{{ __('public.nav.installment') }}</option>
                            <option value="rent">{{ __('public.nav.rent') }}</option>
                        </select>
                    </div>

                    <div class="sm:col-span-4">
                        <label for="home-search-q" class="sr-only">{{ __('public.catalog.filters.keyword') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-stone-400">
                                <x-public.icon name="magnifying-glass" class="h-4 w-4" />
                            </span>
                            <input
                                id="home-search-q"
                                type="text"
                                wire:model="q"
                                placeholder="{{ __('public.home.search_placeholder') }}"
                                class="block w-full min-h-12 rounded-xl border border-[#E4DFD5] bg-white ps-10 pe-3 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                            >
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="home-search-location" class="sr-only">{{ __('public.home.search_location') }}</label>
                        <select
                            id="home-search-location"
                            wire:model="locationId"
                            class="block w-full min-h-12 rounded-xl border border-[#E4DFD5] bg-white px-3 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                        >
                            <option value="">{{ __('public.home.search_all_locations') }}</option>
                            @foreach ($locations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="home-search-category" class="sr-only">{{ __('public.catalog.filters.category') }}</label>
                        <select
                            id="home-search-category"
                            wire:model="category"
                            class="block w-full min-h-12 rounded-xl border border-[#E4DFD5] bg-white px-3 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                        >
                            <option value="">{{ __('public.home.all_categories_option') }}</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <button
                            type="submit"
                            class="inline-flex w-full min-h-12 items-center justify-center rounded-xl bg-[#142E26] px-4 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#0D201A] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26]"
                        >
                            {{ __('public.home.search_button') }}
                        </button>
                    </div>
                </form>

                @if ($spotlightDistricts !== [])
                    <div class="flex flex-wrap items-center gap-2 border-t border-[#EFECE5] pt-3">
                        <span class="caption-4 text-stone-500">{{ __('public.home.quick_districts_label') }}</span>
                        @foreach ($spotlightDistricts as $district)
                            <a
                                href="{{ $district['route'] }}"
                                wire:navigate.hover
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-1 caption-4 text-[#0E1111] transition duration-300 hover:border-[#142E26] hover:bg-white"
                            >
                                <span>{{ $district['name_ar'] }}</span>
                                <span class="font-mono caption-5 text-[#8A622F]" dir="ltr">({{ $district['count'] }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-16 sm:px-6 sm:py-24">
        {{-- 2-Step Guided Concierge (Zero-Confusion Entry) --}}
        <section
            x-data="{
                step: 1,
                intent: 'buy',
                locationId: '',
                payment: 'cash',
                goCatalog() {
                    let base = this.intent === 'rent'
                        ? '{{ route('public.rent') }}'
                        : (this.payment === 'installment' ? '{{ route('public.installment') }}' : '{{ route('public.sale') }}');
                    if (this.locationId) {
                        base += (base.includes('?') ? '&' : '?') + 'locationId=' + encodeURIComponent(this.locationId);
                    }
                    window.location.href = base;
                }
            }"
            class="rounded-3xl border border-[#E5DEC9] bg-white p-6 sm:p-8 shadow-sm space-y-5"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="caption-3 text-[#9B7338]">{{ __('public.concierge.eyebrow') }}</p>
                    <h2 class="heading-5 text-[#0E1111]" x-text="step === 1 ? '{{ __('public.concierge.title') }}' : '{{ __('public.concierge.step_2_title') }}'"></h2>
                </div>
                <button
                    type="button"
                    x-show="step === 2"
                    x-cloak
                    @click="step = 1"
                    class="inline-flex min-h-10 items-center rounded-xl border border-[#E5DEC9] px-3.5 py-1.5 caption-2 font-semibold text-[#142E26] hover:bg-[#FAF6EE]"
                >
                    {{ __('public.concierge.back') }}
                </button>
            </div>

            <div x-show="step === 1" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <button type="button" @click="intent = 'buy'; step = 2" class="group flex flex-col items-start gap-1.5 rounded-2xl border border-[#E5DEC9] bg-[#FAF6EE] p-4 text-start transition hover:border-[#142E26] hover:bg-white">
                    <span class="title-3 font-semibold text-[#142E26]">{{ __('public.concierge.step_1_buy') }}</span>
                    <span class="caption-3 text-stone-600">{{ __('public.concierge.step_1_buy_sub') }}</span>
                </button>
                <button type="button" @click="intent = 'rent'; payment = 'cash'; step = 2" class="group flex flex-col items-start gap-1.5 rounded-2xl border border-[#E5DEC9] bg-[#FAF6EE] p-4 text-start transition hover:border-[#142E26] hover:bg-white">
                    <span class="title-3 font-semibold text-[#142E26]">{{ __('public.concierge.step_1_rent') }}</span>
                    <span class="caption-3 text-stone-600">{{ __('public.concierge.step_1_rent_sub') }}</span>
                </button>
                <a href="{{ route('owners.portal') }}" class="group flex flex-col items-start gap-1.5 rounded-2xl border border-[#E5DEC9] bg-[#FAF6EE] p-4 text-start transition hover:border-[#BD9151] hover:bg-white">
                    <span class="title-3 font-semibold text-[#142E26]">{{ __('public.concierge.step_1_sell') }}</span>
                    <span class="caption-3 text-stone-600">{{ __('public.concierge.step_1_sell_sub') }}</span>
                </a>
                <a href="{{ route('public.map') }}" class="group flex flex-col items-start gap-1.5 rounded-2xl border border-[#BD9151]/60 bg-[#142E26] p-4 text-start text-white transition hover:bg-[#0D201A]">
                    <span class="title-3 font-semibold text-[#BD9151]">{{ __('public.concierge.step_1_map') }}</span>
                    <span class="caption-3 text-stone-200">{{ __('public.concierge.step_1_map_sub') }}</span>
                </a>
            </div>

            <div x-show="step === 2" x-cloak class="flex flex-wrap items-center justify-between gap-4 border-t border-[#E5DEC9] pt-4">
                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="locationId" class="min-h-11 rounded-xl border border-[#E5DEC9] bg-[#FAF6EE] px-4 py-2 text-sm text-[#0E1111]">
                        <option value="">{{ __('public.concierge.all_areas') }}</option>
                        @foreach ($locations as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <template x-if="intent === 'buy'">
                        <div class="inline-flex rounded-xl border border-[#E5DEC9] bg-[#FAF6EE] p-1">
                            <button type="button" @click="payment = 'cash'" :class="payment === 'cash' ? 'bg-[#142E26] text-white' : 'text-stone-700'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">{{ __('public.concierge.cash_mode') }}</button>
                            <button type="button" @click="payment = 'installment'" :class="payment === 'installment' ? 'bg-[#BD9151] text-[#0E1111]' : 'text-stone-700'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">{{ __('public.concierge.installment_mode') }}</button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="goCatalog()" class="inline-flex min-h-11 items-center rounded-xl bg-[#142E26] px-6 py-2.5 button-sm text-white hover:bg-[#0D201A] transition">
                    {{ __('public.concierge.show_results') }}
                </button>
            </div>
        </section>

        {{-- Band 2: Beni Suef Neighborhood Spotlight Bento Grid --}}
        @if ($spotlightDistricts !== [])
            <section data-reveal class="space-y-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl space-y-2">
                        <p class="caption-3 text-[#8A622F]">{{ __('public.districts.eyebrow') }}</p>
                        <h2 class="heading-3 text-[#0E1111]">{{ __('public.districts.title') }}</h2>
                        <p class="body-6 text-stone-600">{{ __('public.districts.subtitle') }}</p>
                    </div>
                    <a
                        href="{{ route('public.sale') }}"
                        wire:navigate.hover
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#E4DFD5] bg-white px-4 py-2 button-sm text-[#0E1111] hover:border-[#142E26] transition"
                    >
                        <span>{{ __('public.home.view_all') }}</span>
                        <x-public.icon name="arrow-left" class="h-4 w-4" />
                    </a>
                </div>

                <div class="grid gap-5 md:grid-cols-12">
                    @foreach ($spotlightDistricts as $idx => $district)
                        @php
                            $spanClass = match ($idx) {
                                0, 3 => 'md:col-span-7',
                                default => 'md:col-span-5',
                            };
                        @endphp
                        <a
                            href="{{ $district['route'] }}"
                            wire:navigate.hover
                            class="{{ $spanClass }} group relative flex min-h-64 flex-col justify-end overflow-hidden rounded-3xl border border-[#E4DFD5] bg-[#0E1111] p-6 text-white transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] hover:border-[#BD9151]"
                        >
                            <img
                                src="{{ $district['image'] }}"
                                alt="{{ $district['name_ar'] }}"
                                loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover opacity-75 transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.05]"
                            >
                            <div class="absolute inset-0 bg-[#0E1111]/45 transition duration-500 group-hover:bg-[#0E1111]/35"></div>

                            <div class="relative flex flex-wrap items-end justify-between gap-4">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 caption-4 text-[#E6CFAF] backdrop-blur-sm">
                                        {{ __('public.districts.units_count', ['count' => $district['count']]) }}
                                    </span>
                                    <h3 class="heading-5 text-white">{{ $district['name_ar'] }}</h3>
                                </div>

                                @if ($district['min_price'] !== null)
                                    <div class="rounded-xl bg-[#0E1111]/80 px-3.5 py-2 text-end backdrop-blur-sm">
                                        <p class="caption-5 text-stone-300">{{ __('public.districts.starting_from') }}</p>
                                        <p class="font-mono title-4 text-white" dir="ltr">
                                            {{ number_format($district['min_price']) }}
                                            <span class="font-sans caption-5">{{ __('public.card.egp') }}</span>
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Band 3: Live Curated Inventory Showcase (All 3 collections remain SSR-rendered) --}}
        <section x-data="{ activeTab: 'all' }" data-reveal class="space-y-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="inline-flex flex-wrap items-center gap-2 rounded-2xl border border-[#E4DFD5] bg-white p-2">
                    @foreach ([
                        'all' => __('public.home.tabs.all'),
                        'sale' => __('public.home.tabs.sale'),
                        'installment' => __('public.home.tabs.installment'),
                        'rent' => __('public.home.tabs.rent'),
                    ] as $tabKey => $tabLabel)
                        <button
                            type="button"
                            @click="activeTab = '{{ $tabKey }}'"
                            :class="activeTab === '{{ $tabKey }}' ? 'bg-[#0E1111] text-white' : 'text-stone-700 hover:bg-[#EFECE5]'"
                            class="inline-flex min-h-11 items-center rounded-xl px-4 py-2 button-sm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E]"
                        >
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                <a
                    href="{{ route('public.sale') }}"
                    wire:navigate.hover
                    class="inline-flex min-h-11 items-center gap-2 button-sm text-[#142E26] hover:text-[#0D201A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26] rounded-lg px-2"
                >
                    <span>{{ __('public.home.view_all') }}</span>
                    <x-public.icon name="arrow-left" class="h-4 w-4" />
                </a>
            </div>

            <div x-show="activeTab === 'all' || activeTab === 'sale'" class="space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.home.latest_sale') }}</h2>
                    <a href="{{ route('public.sale') }}" wire:navigate.hover class="caption-3 text-[#142E26] hover:underline">{{ __('public.home.view_all') }}</a>
                </div>
                @if ($saleListings->isEmpty())
                    <p class="rounded-2xl border border-[#E4DFD5] bg-white p-6 body-6 text-stone-500">{{ __('public.home.no_listings_yet') }}</p>
                @else
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($saleListings as $listing)
                            <x-public.listing-card :listing="$listing" :key="'home-sale-'.$listing->id" />
                        @endforeach
                    </div>
                @endif
            </div>

            <div x-show="activeTab === 'all' || activeTab === 'installment'" class="space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.home.latest_installment') }}</h2>
                    <a href="{{ route('public.installment') }}" wire:navigate.hover class="caption-3 text-[#142E26] hover:underline">{{ __('public.home.view_all') }}</a>
                </div>
                @if ($installmentListings->isEmpty())
                    <p class="rounded-2xl border border-[#E4DFD5] bg-white p-6 body-6 text-stone-500">{{ __('public.home.no_listings_yet') }}</p>
                @else
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($installmentListings as $listing)
                            <x-public.listing-card :listing="$listing" :key="'home-inst-'.$listing->id" />
                        @endforeach
                    </div>
                @endif
            </div>

            <div x-show="activeTab === 'all' || activeTab === 'rent'" class="space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.home.latest_rent') }}</h2>
                    <a href="{{ route('public.rent') }}" class="caption-3 text-[#8A622F] hover:underline">{{ __('public.home.view_all') }}</a>
                </div>
                @if ($rentListings->isEmpty())
                    <p class="rounded-2xl border border-[#E4DFD5] bg-white p-6 body-6 text-stone-500">{{ __('public.home.no_listings_yet') }}</p>
                @else
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($rentListings as $listing)
                            <x-public.listing-card :listing="$listing" :key="'home-rent-'.$listing->id" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Band 4: Full-Bleed Obsidian Editorial Manifesto + Mandatory Tagline Reveal --}}
    <section class="arch-grid-obsidian border-y border-white/10 py-20 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 space-y-16">
            <div data-tagline-section class="mx-auto max-w-4xl text-center space-y-4">
                <p class="caption-3 text-[#E6CFAF]">{{ __('public.home.trusted_governance_eyebrow') }}</p>
                @php
                    $taglineWords = preg_split('/\s+/u', trim((string) __('public.home.tagline_reveal'))) ?: [];
                @endphp
                <p class="heading-3 mx-auto max-w-[680px] leading-relaxed text-white">
                    @foreach ($taglineWords as $word)
                        <span data-tagline-word class="tagline-word me-1.5">{{ $word }}</span>
                    @endforeach
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach ([
                    'verified' => 'calendar-check',
                    'transparent' => 'currency-circle-dollar',
                    'reservation_safety' => 'shield-check',
                ] as $key => $iconName)
                    <article class="rounded-3xl border border-white/10 bg-[#171C1B] p-7 space-y-4">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl border border-white/15 bg-white/5 text-[#E6CFAF]">
                            <x-public.icon :name="$iconName" class="h-6 w-6" />
                        </span>
                        <h3 class="title-2 text-white">{{ __("public.home.benefits.items.{$key}.title") }}</h3>
                        <p class="body-6 leading-relaxed text-stone-300">{{ __("public.home.benefits.items.{$key}.body") }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-20 px-4 py-16 sm:px-6 sm:py-24">
        {{-- Band 5: Interactive Installment & Financing Simulator --}}
        <section data-reveal class="grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="space-y-5 lg:col-span-5">
                <p class="caption-3 text-[#8A622F]">{{ __('public.home.calculator_section_eyebrow') }}</p>
                <h2 class="heading-3 text-[#0E1111]">{{ __('public.home.calculator_section_title') }}</h2>
                <p class="body-3 leading-relaxed text-stone-600">{{ __('public.home.calculator_section_body') }}</p>

                <ul class="space-y-3 pt-2">
                    @foreach (__('public.home.problem_solution.solutions') as $solution)
                        <li class="flex items-start gap-3 body-6 text-stone-800">
                            <x-public.icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-[#142E26]" />
                            <span>{{ $solution }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-7">
                <x-public.installment-calculator :initial-price="2000000" :compact="false" />
            </div>
        </section>

        {{-- Band 6: 3-Step Advisory Process --}}
        <section data-reveal class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-12 space-y-8">
            <div class="max-w-[680px] space-y-2">
                <p class="caption-3 text-[#8A622F]">{{ __('public.home.how_it_works.eyebrow') }}</p>
                <h2 class="heading-3 text-[#0E1111]">{{ __('public.home.how_it_works.title') }}</h2>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach (__('public.home.how_it_works.steps') as $step)
                    <div class="rounded-2xl border border-[#E4DFD5] bg-[#F7F5F0] p-6 space-y-3">
                        <span class="font-mono heading-4 text-[#BD9151]" dir="ltr">{{ $step['number'] }}</span>
                        <h3 class="title-2 text-[#0E1111]">{{ $step['title'] }}</h3>
                        <p class="body-6 leading-relaxed text-stone-600">{{ $step['body'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Band 7: FAQ Editorial 2-Column Split --}}
        <section data-reveal class="grid gap-10 lg:grid-cols-12">
            <div class="space-y-3 lg:col-span-4 lg:sticky lg:top-28 lg:self-start">
                <p class="caption-3 text-[#8A622F]">{{ __('public.home.faq.eyebrow') }}</p>
                <h2 class="heading-3 text-[#0E1111]">{{ __('public.home.faq.title') }}</h2>
                <p class="body-6 text-stone-600">{{ __('public.home.benefits.items.privacy.body') }}</p>
            </div>

            <div x-data="{ openIdx: 0 }" class="grid gap-3 lg:col-span-8">
                @foreach (__('public.home.faq.items') as $idx => $faq)
                    <div class="rounded-2xl border border-[#E4DFD5] bg-white">
                        <button
                            type="button"
                            @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}"
                            :aria-expanded="(openIdx === {{ $idx }}).toString()"
                            class="flex w-full min-h-14 items-center justify-between gap-4 px-6 py-4 text-start title-3 text-[#0E1111] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] rounded-2xl"
                        >
                            <span>{{ $faq['q'] }}</span>
                            <span
                                class="shrink-0 text-stone-500 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                :class="openIdx === {{ $idx }} ? 'rotate-180' : ''"
                            >
                                <x-public.icon name="caret-down" class="h-5 w-5" />
                            </span>
                        </button>
                        <div x-show="openIdx === {{ $idx }}" x-cloak class="border-t border-[#EFECE5] px-6 py-4 body-6 leading-relaxed text-stone-600">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Band 8: Final Conversion CTA (Architectural Emerald) + Owner Portal Strip --}}
        <div class="space-y-6">
            <section data-reveal class="rounded-3xl bg-[#142E26] p-8 sm:p-12 text-white">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                    <div class="space-y-4 lg:col-span-7">
                        <h2 class="heading-3 max-w-[680px] text-white">{{ __('public.home.final_cta.title') }}</h2>
                        <p class="body-3 max-w-[680px] text-stone-200">{{ __('public.home.final_cta.subtitle') }}</p>
                        <ul class="space-y-2 pt-2">
                            @foreach (__('public.home.final_cta.guarantees') as $guarantee)
                                <li class="flex items-center gap-2.5 body-6 text-stone-100">
                                    <x-public.icon name="check-circle" class="h-5 w-5 shrink-0 text-[#E6CFAF]" />
                                    <span>{{ $guarantee }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="flex flex-col items-start gap-3 lg:col-span-5 lg:items-end">
                        <a
                            href="{{ route('public.sale') }}"
                            wire:navigate.hover
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-7 py-3 button-md text-[#0E1111] transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#F7F5F0] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <span>{{ __('public.home.final_cta.primary_button') }}</span>
                            <x-public.icon name="arrow-left" class="h-4 w-4" />
                        </a>
                    </div>
                </div>
            </section>

            <section data-reveal class="rounded-3xl border border-[#E4DFD5] bg-[#EFECE5] p-6 sm:p-10 sm:flex sm:items-center sm:justify-between gap-6">
                <div class="max-w-2xl space-y-2">
                    <h2 class="heading-6 text-[#0E1111]">{{ __('public.home.owner_cta_title') }}</h2>
                    <p class="body-6 text-stone-600">{{ __('public.home.owner_cta_body') }}</p>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3 sm:mt-0">
                    <a
                        href="{{ route('owners.submit') }}"
                        wire:navigate.hover
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0E1111] bg-[#0E1111] px-5 py-2.5 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-stone-800 active:scale-[0.98]"
                    >
                        {{ __('public.home.owner_cta_button') }}
                    </a>
                    <a
                        href="{{ route('owners.track') }}"
                        wire:navigate.hover
                        class="inline-flex min-h-11 items-center justify-center px-3 py-2 button-sm text-[#142E26] hover:underline"
                    >
                        {{ __('public.nav.track_request') }}
                    </a>
                </div>
            </section>

            {{-- Dara Android App Download Section --}}
            <section data-reveal class="rounded-3xl border border-[#BD9151]/40 bg-[#0E1111] p-6 sm:p-10 text-white sm:flex sm:items-center sm:justify-between gap-6">
                <div class="max-w-2xl space-y-2">
                    <p class="caption-3 text-[#BD9151]">{{ __('public.app_download.eyebrow') }}</p>
                    <h2 class="heading-5 text-white">{{ __('public.app_download.title') }}</h2>
                    <p class="body-6 text-stone-300">{{ __('public.app_download.subtitle') }}</p>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3 sm:mt-0">
                    <a
                        href="{{ route('public.download-app') }}"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#BD9151] px-6 py-3 button-sm font-bold text-[#0E1111] transition hover:opacity-95 active:scale-[0.98]"
                    >
                        <span>{{ __('public.app_download.cta') }}</span>
                    </a>
                    <a
                        href="{{ route('public.map') }}"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 bg-white/10 px-5 py-3 button-sm text-white transition hover:bg-white/20"
                    >
                        {{ __('public.nav.map') }}
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>
