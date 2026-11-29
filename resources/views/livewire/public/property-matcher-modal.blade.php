<div
    x-data="{
        open: false,
        init() {
            if (!localStorage.getItem('dara_matcher_seen_v1')) {
                setTimeout(() => { this.open = true; }, 650);
            }
        },
        closeModal() {
            this.open = false;
            localStorage.setItem('dara_matcher_seen_v1', '1');
        },
        openModal() {
            this.open = true;
            localStorage.setItem('dara_matcher_seen_v1', '1');
        }
    }"
    @open-dara-matcher.window="openModal()"
    @keydown.escape.window="if (open) closeModal()"
>
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-[#0E1111]/75 p-3 sm:p-6 backdrop-blur-md"
    >
        <div
            @click.outside="closeModal()"
            class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-[#BD9151]/40 bg-[#FAF6EE] text-[#0E1111] shadow-2xl"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between gap-3 border-b border-[#E5DEC9] bg-[#142E26] px-5 py-4 text-white">
                <div class="space-y-0.5">
                    <p class="caption-4 text-[#BD9151]">{{ __('public.matcher.eyebrow') }}</p>
                    <p class="title-3 font-semibold">
                        @if ($step <= 3)
                            {{ __('public.matcher.step_indicator', ['current' => $step]) }}
                        @else
                            {{ __('public.matcher.results_title') }}
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    @if ($step > 1 && $step <= 3)
                        <button
                            type="button"
                            wire:click="back"
                            class="inline-flex min-h-10 items-center rounded-xl border border-white/20 bg-white/10 px-3 py-1.5 caption-3 text-white hover:bg-white/20 transition"
                        >
                            {{ __('public.matcher.back') }}
                        </button>
                    @endif

                    <button
                        type="button"
                        @click="closeModal()"
                        class="inline-flex min-h-10 items-center rounded-xl border border-white/20 bg-white/10 px-3 py-1.5 caption-3 text-stone-200 hover:bg-white/20 transition"
                    >
                        {{ __('public.matcher.skip') }}
                    </button>
                </div>
            </div>

            {{-- Progress Bar --}}
            <div class="h-1 w-full bg-[#E5DEC9]">
                <div
                    class="h-full bg-[#BD9151] transition-all duration-300"
                    style="width: {{ min(100, (int) round(($step / 4) * 100)) }}%"
                ></div>
            </div>

            {{-- Body --}}
            <div class="flex-1 overflow-y-auto p-5 sm:p-7 space-y-5">
                @if ($step === 1)
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.matcher.step_1_title') }}</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            'buy' => ['icon' => 'buildings', 'dark' => false],
                            'installment' => ['icon' => 'currency-circle-dollar', 'dark' => false],
                            'rent' => ['icon' => 'key', 'dark' => false],
                            'sell' => ['icon' => 'shield-check', 'dark' => true],
                        ] as $goalKey => $meta)
                            <button
                                type="button"
                                wire:click="chooseGoal('{{ $goalKey }}')"
                                wire:loading.attr="disabled"
                                class="flex items-start gap-3 rounded-2xl border p-4 text-start transition duration-200 active:scale-[0.99] {{ $meta['dark'] ? 'border-[#BD9151]/60 bg-[#142E26] text-white hover:bg-[#0D201A]' : 'border-[#E5DEC9] bg-white text-[#0E1111] hover:border-[#142E26] hover:shadow-sm' }}"
                            >
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $meta['dark'] ? 'bg-[#BD9151]/20 text-[#BD9151]' : 'bg-[#FAF6EE] text-[#142E26]' }}">
                                    <x-public.icon :name="$meta['icon']" class="h-5 w-5" />
                                </span>
                                <span class="space-y-1">
                                    <span class="block title-4 font-semibold">{{ __("public.matcher.goals.{$goalKey}.title") }}</span>
                                    <span class="block caption-3 {{ $meta['dark'] ? 'text-stone-300' : 'text-stone-600' }}">{{ __("public.matcher.goals.{$goalKey}.sub") }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                @elseif ($step === 2)
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.matcher.step_2_title') }}</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($budgetOptions as $option)
                            <button
                                type="button"
                                wire:click="chooseBudget({{ $option['value'] === null ? 'null' : $option['value'] }})"
                                wire:loading.attr="disabled"
                                class="flex min-h-14 items-center justify-between rounded-2xl border border-[#E5DEC9] bg-white px-5 py-4 text-start title-4 font-semibold text-[#142E26] transition hover:border-[#142E26] hover:bg-[#FAF6EE]"
                            >
                                <span>{{ $option['label'] }}</span>
                                <x-public.icon name="arrow-left" class="h-4 w-4 text-[#BD9151]" />
                            </button>
                        @endforeach
                    </div>
                @elseif ($step === 3)
                    <h2 class="heading-5 text-[#0E1111]">{{ __('public.matcher.step_3_title') }}</h2>
                    <div class="flex flex-wrap gap-2.5">
                        <button
                            type="button"
                            wire:click="chooseLocation(null)"
                            wire:loading.attr="disabled"
                            class="inline-flex min-h-11 items-center rounded-xl border border-[#142E26] bg-[#142E26] px-4 py-2 button-sm text-white hover:bg-[#0D201A] transition"
                        >
                            {{ __('public.home.search_all_locations') }}
                        </button>
                        @foreach ($locations as $locId => $locName)
                            <button
                                type="button"
                                wire:click="chooseLocation({{ $locId }})"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 items-center rounded-xl border border-[#E5DEC9] bg-white px-4 py-2 button-sm text-[#0E1111] hover:border-[#142E26] hover:bg-[#FAF6EE] transition"
                            >
                                {{ $locName }}
                            </button>
                        @endforeach
                    </div>
                @else
                    @if (! $hasExactMatch)
                        <div class="rounded-2xl border border-[#BD9151]/50 bg-[#BD9151]/10 px-4 py-3 caption-2 text-[#142E26]">
                            {{ __('public.matcher.results_fallback_note') }}
                        </div>
                    @endif

                    @if ($results === [])
                        <p class="rounded-2xl border border-[#E5DEC9] bg-white p-6 text-center body-6 text-stone-600">
                            {{ __('public.home.no_listings_yet') }}
                        </p>
                    @else
                        <div class="space-y-3">
                            @foreach ($results as $item)
                                <article class="flex flex-col gap-3 rounded-2xl border border-[#E5DEC9] bg-white p-4 sm:flex-row sm:items-center">
                                    <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-[#EFECE5] sm:w-32">
                                        @if ($item['cover_url'] !== null)
                                            <img src="{{ $item['cover_url'] }}" alt="{{ $item['title_ar'] }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-stone-400">
                                                <x-public.icon name="buildings" class="h-8 w-8" />
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-lg bg-[#BD9151] px-2.5 py-0.5 caption-4 font-bold text-[#0E1111]">
                                                {{ __('public.matcher.match_badge', ['percent' => $item['match_percent']]) }}
                                            </span>
                                            <span class="caption-3 text-[#9B7338]">{{ $item['location_name_ar'] }}</span>
                                            <span class="font-mono caption-4 text-stone-400" dir="ltr">{{ $item['code'] }}</span>
                                        </div>

                                        <h3 class="title-4 font-semibold text-[#0E1111] line-clamp-1">{{ $item['title_ar'] }}</h3>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono title-4 font-bold text-[#142E26]" dir="ltr">
                                                {{ number_format($item['asking_price']) }} {{ __('public.card.egp') }}
                                            </span>
                                            @foreach ($item['reasons'] as $reason)
                                                <span class="rounded-md bg-[#FAF6EE] px-2 py-0.5 caption-5 text-stone-700 border border-[#E5DEC9]">{{ $reason }}</span>
                                            @endforeach
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 pt-1">
                                            <a
                                                href="{{ $item['map_url'] }}"
                                                @click="closeModal()"
                                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-[#BD9151] bg-[#FAF6EE] px-3 py-1.5 caption-3 font-semibold text-[#142E26] hover:bg-[#BD9151]/20 transition"
                                            >
                                                <x-public.icon name="map-pin" class="h-4 w-4 text-[#BD9151]" />
                                                <span>{{ __('public.matcher.view_on_map_3d') }}</span>
                                            </a>
                                            <a
                                                href="{{ $item['detail_url'] }}"
                                                wire:navigate.hover
                                                @click="closeModal()"
                                                class="inline-flex min-h-10 items-center rounded-xl bg-[#142E26] px-3.5 py-1.5 caption-3 font-semibold text-white hover:bg-[#0D201A] transition"
                                            >
                                                {{ __('public.matcher.view_details') }}
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E5DEC9] pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($whatsappUrl !== '')
                                <a
                                    href="{{ $whatsappUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#142E26] px-4 py-2 button-sm text-white hover:bg-[#0D201A] transition"
                                >
                                    <x-public.icon name="whatsapp-logo" class="h-5 w-5" />
                                    <span>{{ __('public.matcher.whatsapp_all_cta') }}</span>
                                </a>
                            @endif
                            <a
                                href="{{ route('public.contact') }}"
                                wire:navigate.hover
                                @click="closeModal()"
                                class="inline-flex min-h-11 items-center rounded-xl border border-[#142E26] bg-white px-4 py-2 button-sm text-[#142E26] hover:bg-[#FAF6EE] transition"
                            >
                                {{ __('public.matcher.custom_search_cta') }}
                            </a>
                        </div>

                        <button
                            type="button"
                            wire:click="restart"
                            class="inline-flex min-h-10 items-center px-3 py-1.5 caption-3 text-stone-600 hover:text-[#142E26]"
                        >
                            {{ __('public.matcher.restart') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
