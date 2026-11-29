@php
    $areaSqm = (float) $property->area_sqm;
    $askingPrice = (float) $listing->asking_price;
    $pricePerSqm = ($listing->offer_type === \App\Domains\Properties\Enums\OfferType::Sale && $areaSqm > 0)
        ? round($askingPrice / $areaSqm)
        : null;
    $galleryUrls = $publicPhotos->map(static fn ($m): string => $m->getUrl('gallery'))->values()->all();
@endphp

<div
    x-data="{
        lightboxOpen: false,
        lightboxIdx: 0,
        photos: @js($galleryUrls),
        openLightbox(index) {
            if (this.photos.length === 0) return;
            this.lightboxIdx = index;
            this.lightboxOpen = true;
        },
        nextPhoto() {
            if (this.photos.length === 0) return;
            this.lightboxIdx = (this.lightboxIdx + 1) % this.photos.length;
        },
        prevPhoto() {
            if (this.photos.length === 0) return;
            this.lightboxIdx = (this.lightboxIdx - 1 + this.photos.length) % this.photos.length;
        }
    }"
    @keydown.escape.window="lightboxOpen = false"
    @keydown.arrow-left.window="if (lightboxOpen) nextPhoto()"
    @keydown.arrow-right.window="if (lightboxOpen) prevPhoto()"
    class="space-y-8 pb-20 lg:pb-0"
>
    <div>
        <a
            href="{{ route('public.'.$offerType) }}"
            class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 button-sm text-stone-700 transition duration-300 hover:text-[#0D4A3E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E]"
        >
            <x-public.icon name="arrow-left" class="h-4 w-4 rotate-180" />
            <span>{{ __('public.detail.back_to_catalog') }}</span>
        </a>
    </div>

    {{-- Header Summary --}}
    <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-[#0E1111] px-3 py-1 caption-3 text-white">{{ $listing->offer_type->label() }}</span>
                <span class="inline-flex items-center gap-1 rounded-lg bg-[#F7F5F0] px-3 py-1 caption-3 text-[#8A622F] border border-[#E4DFD5]">
                    <x-public.icon name="map-pin" class="h-3.5 w-3.5" />
                    <span>{{ $property->location->name_ar }}</span>
                </span>
                @if ($property->last_verified_at !== null)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-[#0D4A3E]/10 px-3 py-1 caption-3 text-[#0D4A3E]">
                        <x-public.icon name="shield-check" class="h-3.5 w-3.5" />
                        <span>{{ __('public.detail.verified_at_label', ['date' => $property->last_verified_at->format('Y-m-d')]) }}</span>
                    </span>
                @endif
                @if ($isReserved)
                    <span class="rounded-lg bg-rose-800 px-3 py-1 caption-3 text-white">{{ __('public.card.reserved_badge') }}</span>
                @elseif ($isRentedDisclosed)
                    <span class="rounded-lg bg-[#8A622F] px-3 py-1 caption-3 text-white">{{ __('public.card.rented_disclosed_badge') }}</span>
                @endif
            </div>
            <span class="font-mono title-4 text-stone-500" dir="ltr">{{ $property->code }}</span>
        </div>

        <h1 class="heading-3 max-w-[740px] text-[#0E1111]">{{ $property->title_ar }}</h1>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#EFECE5] pt-5">
            <div class="space-y-1">
                <div class="flex flex-wrap items-baseline gap-3">
                    <span class="heading-4 font-mono text-[#0D4A3E]" dir="ltr">
                        {{ number_format($askingPrice) }}
                    </span>
                    <span class="title-3 text-[#0D4A3E]">{{ __('public.card.egp') }}</span>
                    @if ($listing->rent_period !== null)
                        <span class="body-5 text-stone-500">/ {{ $listing->rent_period->label() }}</span>
                    @endif
                    @if ($listing->cash_price !== null)
                        <span class="body-6 text-stone-600">
                            {{ __('public.detail.cash_price_label') }}: {{ number_format((float) $listing->cash_price) }} {{ __('public.card.egp') }}
                        </span>
                    @endif
                </div>
                @if ($pricePerSqm !== null)
                    <p class="font-mono caption-4 text-stone-500" dir="ltr">
                        {{ __('public.card.price_per_sqm', ['price' => number_format($pricePerSqm)]) }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ $whatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0D4A3E] px-4 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E]"
                >
                    <x-public.icon name="whatsapp-logo" class="h-5 w-5" />
                    <span>{{ __('public.detail.whatsapp_cta') }}</span>
                </a>
                <button
                    type="button"
                    @click="toggleFavorite({{ $listing->id }})"
                    :class="hasFavorite({{ $listing->id }}) ? 'border-[#A67C46] bg-[#A67C46]/10 text-[#8A622F]' : 'border-[#E4DFD5] bg-white text-stone-700 hover:bg-[#EFECE5]'"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border px-4 py-2 button-xsm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98]"
                >
                    <span x-show="!hasFavorite({{ $listing->id }})"><x-public.icon name="heart" class="h-4 w-4" /></span>
                    <span x-show="hasFavorite({{ $listing->id }})" x-cloak><x-public.icon name="heart-fill" class="h-4 w-4 text-[#A67C46]" /></span>
                    <span x-text="hasFavorite({{ $listing->id }}) ? '{{ __('public.card.favorite_saved') }}' : '{{ __('public.card.favorite_add') }}'"></span>
                </button>
                <button
                    type="button"
                    @click="toggleCompare({{ $listing->id }})"
                    :class="hasCompare({{ $listing->id }}) ? 'border-[#0D4A3E] bg-[#0D4A3E]/10 text-[#0D4A3E]' : 'border-[#E4DFD5] bg-white text-stone-700 hover:bg-[#EFECE5]'"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border px-4 py-2 button-xsm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98]"
                >
                    <x-public.icon name="scales" class="h-4 w-4" />
                    <span x-text="hasCompare({{ $listing->id }}) ? '{{ __('public.card.compare_added') }}' : '{{ __('public.card.compare_add') }}'"></span>
                </button>
            </div>
        </div>
    </section>

    {{-- Asymmetric Bento Public Photos Gallery ONLY (Zero Private Media) --}}
    @if ($publicPhotos->count() === 1)
        @php $photo = $publicPhotos->first(); @endphp
        <section class="rounded-3xl border border-[#E4DFD5] bg-white p-2">
            <button
                type="button"
                @click="openLightbox(0)"
                aria-label="{{ __('public.detail.lightbox_open') }}"
                class="group relative block aspect-[16/9] max-h-[500px] w-full overflow-hidden rounded-2xl bg-[#EFECE5]"
            >
                <img src="{{ $photo->getUrl('gallery') }}" alt="{{ $property->title_ar }}" class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.02]">
            </button>
        </section>
    @elseif ($publicPhotos->count() === 2)
        <section class="grid gap-4 rounded-3xl border border-[#E4DFD5] bg-white p-2 sm:grid-cols-2">
            @foreach ($publicPhotos as $idx => $photo)
                <button
                    type="button"
                    @click="openLightbox({{ $idx }})"
                    aria-label="{{ __('public.detail.lightbox_open') }}"
                    class="group relative block aspect-[4/3] w-full overflow-hidden rounded-2xl bg-[#EFECE5]"
                >
                    <img src="{{ $photo->getUrl('gallery') }}" alt="{{ $property->title_ar }}" class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.03]">
                </button>
            @endforeach
        </section>
    @elseif ($publicPhotos->count() >= 3)
        @php
            $leadPhoto = $publicPhotos->first();
            $sidePhotos = $publicPhotos->slice(1, 2)->values();
        @endphp
        <section class="grid gap-3 rounded-3xl border border-[#E4DFD5] bg-white p-2 lg:grid-cols-12">
            <button
                type="button"
                @click="openLightbox(0)"
                aria-label="{{ __('public.detail.lightbox_open') }}"
                class="group relative block aspect-[4/3] lg:aspect-auto lg:h-[440px] lg:col-span-8 w-full overflow-hidden rounded-2xl bg-[#EFECE5]"
            >
                <img src="{{ $leadPhoto->getUrl('gallery') }}" alt="{{ $property->title_ar }}" class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.03]">
                <span class="absolute bottom-3 start-3 inline-flex items-center gap-1.5 rounded-xl bg-[#0E1111]/80 px-3 py-1.5 caption-4 text-white backdrop-blur-sm">
                    <x-public.icon name="images" class="h-4 w-4 text-[#E6CFAF]" />
                    <span>{{ __('public.detail.lightbox_open') }} ({{ $publicPhotos->count() }})</span>
                </span>
            </button>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 lg:grid-rows-2 lg:h-[440px] lg:col-span-4">
                @foreach ($sidePhotos as $sideIdx => $photo)
                    <button
                        type="button"
                        @click="openLightbox({{ $sideIdx + 1 }})"
                        aria-label="{{ __('public.detail.lightbox_open') }}"
                        class="group relative block aspect-[4/3] lg:aspect-auto lg:h-full w-full overflow-hidden rounded-2xl bg-[#EFECE5]"
                    >
                        <img src="{{ $photo->getUrl('gallery') }}" alt="{{ $property->title_ar }}" class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.04]">
                    </button>
                @endforeach
            </div>
        </section>
    @else
        <section class="flex aspect-[16/5] flex-col items-center justify-center gap-2 rounded-3xl border border-[#E4DFD5] bg-[#EFECE5] text-stone-600">
            <x-public.icon name="buildings" class="h-10 w-10 text-stone-400" />
            <span class="body-5">{{ __('public.detail.no_photos') }}</span>
        </section>
    @endif

    <div class="grid gap-8 lg:grid-cols-12">
        {{-- Specs, Tenancy Disclosure, Installments & Simulator --}}
        <div class="min-w-0 space-y-6 lg:col-span-7">
            @if ($isRentedDisclosed)
                <section class="rounded-3xl border border-[#A67C46]/50 bg-[#EFECE5] p-6 space-y-4">
                    <h2 class="heading-6 text-[#0E1111]">{{ __('public.detail.tenancy_disclosure_title') }}</h2>
                    <p class="body-6 leading-relaxed text-stone-800">{{ $listing->tenancy_disclosure_summary }}</p>
                    <dl class="grid gap-3 pt-2 sm:grid-cols-3 caption-4">
                        @if ($property->lease_end_date !== null)
                            <div class="rounded-xl border border-[#E4DFD5] bg-white p-3.5">
                                <dt class="text-stone-500">{{ __('public.detail.lease_end_date') }}</dt>
                                <dd class="mt-1 font-mono body-4 text-[#0E1111]" dir="ltr">{{ $property->lease_end_date->toDateString() }}</dd>
                            </div>
                        @endif
                        @if ($property->current_monthly_rent !== null)
                            <div class="rounded-xl border border-[#E4DFD5] bg-white p-3.5">
                                <dt class="text-stone-500">{{ __('public.detail.current_monthly_rent') }}</dt>
                                <dd class="mt-1 font-mono body-4 text-[#0D4A3E]">{{ number_format((float) $property->current_monthly_rent) }} {{ __('public.card.egp') }}</dd>
                            </div>
                        @endif
                        @if ($property->tenant_vacates_on_sale !== null)
                            <div class="rounded-xl border border-[#E4DFD5] bg-white p-3.5">
                                <dt class="text-stone-500">{{ __('public.detail.tenant_vacates_on_sale') }}</dt>
                                <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->tenant_vacates_on_sale ? __('public.detail.yes') : __('public.detail.no') }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            @endif

            <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 space-y-4">
                <h2 class="heading-6 text-[#0E1111] border-b border-[#EFECE5] pb-3">{{ __('public.detail.specs_title') }}</h2>
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                        <dt class="caption-4 text-stone-500">{{ __('public.detail.location_label') }}</dt>
                        <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->location->name_ar }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                        <dt class="caption-4 text-stone-500">{{ __('public.detail.category_label') }}</dt>
                        <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->category->label() }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                        <dt class="caption-4 text-stone-500">{{ __('public.detail.area_label') }}</dt>
                        <dd class="mt-1 body-4 text-[#0E1111]">{{ number_format($areaSqm) }} {{ __('public.card.area_unit') }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                        <dt class="caption-4 text-stone-500">{{ __('public.detail.finishing_label') }}</dt>
                        <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->finishing_status->label() }}</dd>
                    </div>
                    @if ($property->rooms_count !== null)
                        <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                            <dt class="caption-4 text-stone-500">{{ __('public.detail.rooms_label') }}</dt>
                            <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->rooms_count }}</dd>
                        </div>
                    @endif
                    @if ($property->bathrooms_count !== null)
                        <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4">
                            <dt class="caption-4 text-stone-500">{{ __('public.detail.bathrooms_label') }}</dt>
                            <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->bathrooms_count }}</dd>
                        </div>
                    @endif
                    @if ($property->project !== null)
                        <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-4 sm:col-span-2">
                            <dt class="caption-4 text-stone-500">{{ __('public.detail.project_label') }}</dt>
                            <dd class="mt-1 body-4 text-[#0E1111]">{{ $property->project->name_ar }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Embedded 3D Location Map Card --}}
            <section class="rounded-3xl border border-[#E5DEC9] bg-white p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="caption-3 text-[#9B7338]">{{ $property->location->name_ar }}</p>
                        <h2 class="heading-6 text-[#0E1111]">{{ __('public.map.mini_badge') }}</h2>
                    </div>
                    <a
                        href="{{ route('public.map', ['focus' => $property->code]) }}"
                        class="inline-flex min-h-10 items-center rounded-xl border border-[#E5DEC9] bg-[#FAF6EE] px-3.5 py-1.5 caption-2 font-semibold text-[#142E26] hover:border-[#BD9151] transition"
                    >
                        {{ __('public.map.open_full_map') }}
                    </a>
                </div>
                <div class="overflow-hidden rounded-2xl border border-[#E5DEC9] bg-[#0E1111]">
                    <iframe
                        src="{{ route('public.map', ['embed' => 1, 'mini' => 1, 'focus' => $property->code]) }}"
                        title="{{ __('public.map.mini_badge') }}"
                        loading="lazy"
                        class="h-64 w-full border-0"
                    ></iframe>
                </div>
            </section>

            @if (filled($property->description_ar))
                <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 space-y-3">
                    <h2 class="heading-6 text-[#0E1111]">{{ __('public.detail.description_title') }}</h2>
                    <p class="whitespace-pre-line body-6 leading-relaxed text-stone-700">{{ $property->description_ar }}</p>
                </section>
            @endif

            @if ($installmentPlans->isNotEmpty())
                <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 space-y-4">
                    <h2 class="heading-6 text-[#0E1111]">{{ __('public.detail.installments_title') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#EFECE5] caption-2">
                            <thead class="bg-[#F7F5F0] text-stone-700">
                                <tr>
                                    <th class="px-3 py-3 text-start caption-3">{{ __('public.detail.plan_name') }}</th>
                                    <th class="px-3 py-3 text-start caption-3">{{ __('public.detail.total_price') }}</th>
                                    <th class="px-3 py-3 text-start caption-3">{{ __('public.detail.down_payment') }}</th>
                                    <th class="px-3 py-3 text-start caption-3">{{ __('public.detail.installment_value') }}</th>
                                    <th class="px-3 py-3 text-start caption-3">{{ __('public.detail.installments_count') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EFECE5]">
                                @foreach ($installmentPlans as $plan)
                                    <tr>
                                        <td class="px-3 py-3 body-4 text-[#0E1111]">
                                            {{ $plan->plan_name_ar }}
                                            @if ($plan->is_primary)
                                                <span class="ms-1 rounded bg-[#0D4A3E]/10 px-2 py-0.5 caption-4 text-[#0D4A3E]">{{ __('public.detail.primary_plan') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 font-mono body-5">{{ number_format((float) $plan->total_price) }}</td>
                                        <td class="px-3 py-3 font-mono">{{ number_format((float) $plan->down_payment) }}</td>
                                        <td class="px-3 py-3">{{ number_format((float) $plan->installment_amount) }} ({{ $plan->frequency->label() }})</td>
                                        <td class="px-3 py-3 font-mono">{{ $plan->installments_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ($listing->offer_type === \App\Domains\Properties\Enums\OfferType::Sale)
                <x-public.installment-calculator :initial-price="(int) $askingPrice" :compact="true" :max-price-route="false" />
            @endif
        </div>

        {{-- Viewing Request Form (Disabled cleanly while Reserved) --}}
        <div id="viewing-form" class="min-w-0 lg:col-span-5">
            <section class="sticky top-24 rounded-3xl border border-[#E4DFD5] bg-white p-6 space-y-5">
                <h2 class="heading-6 text-[#0E1111]">{{ __('public.detail.viewing_form_title') }}</h2>

                @if ($isReserved)
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 space-y-2">
                        <p class="body-4 text-rose-900">{{ __('public.detail.reserved_notice_title') }}</p>
                        <p class="caption-2 leading-relaxed text-rose-800">{{ __('public.detail.reserved_notice_body') }}</p>
                    </div>
                @elseif ($viewingSubmitted)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 space-y-2">
                        <p class="body-4 text-emerald-950">{{ __('public.detail.viewing_success_title') }}</p>
                        <p class="caption-2 leading-relaxed text-emerald-900">{{ __('public.detail.viewing_success_body') }}</p>
                    </div>
                @else
                    <form wire:submit="submitViewing" class="space-y-4">
                        <div>
                            <label for="v-name" class="block caption-3 text-stone-700">{{ __('public.detail.customer_name') }}</label>
                            <input
                                id="v-name"
                                type="text"
                                required
                                minlength="3"
                                wire:model="customerName"
                                class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                            >
                            @error('customerName') <p class="mt-1 caption-4 text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="v-phone" class="block caption-3 text-stone-700">{{ __('public.detail.customer_phone') }}</label>
                            <input
                                id="v-phone"
                                type="tel"
                                dir="ltr"
                                required
                                minlength="8"
                                wire:model="customerPhone"
                                placeholder="01000000000"
                                class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-end text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                            >
                            @error('customerPhone') <p class="mt-1 caption-4 text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="v-date" class="block caption-3 text-stone-700">{{ __('public.detail.preferred_date') }}</label>
                                <input id="v-date" type="date" wire:model="preferredDate" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                            </div>
                            <div>
                                <label for="v-channel" class="block caption-3 text-stone-700">{{ __('public.detail.preferred_channel') }}</label>
                                <select id="v-channel" wire:model="preferredContactChannel" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                                    @foreach ($contactChannels as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="v-msg" class="block caption-3 text-stone-700">{{ __('public.detail.message') }}</label>
                            <textarea id="v-msg" rows="2" wire:model="message" class="mt-1.5 block w-full rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"></textarea>
                        </div>
                        <div class="space-y-2 caption-2 text-stone-700">
                            <label class="flex items-start gap-2.5">
                                <input type="checkbox" required wire:model="contactConsentGranted" class="mt-0.5 h-4 w-4 rounded border-stone-300 text-[#0D4A3E] focus:ring-[#0D4A3E]">
                                <span>{{ __('public.detail.contact_consent') }}</span>
                            </label>
                            @error('contactConsentGranted') <p class="caption-4 text-rose-700">{{ $message }}</p> @enderror
                            <label class="flex items-start gap-2.5">
                                <input type="checkbox" wire:model="marketingConsentGranted" class="mt-0.5 h-4 w-4 rounded border-stone-300 text-[#0D4A3E] focus:ring-[#0D4A3E]">
                                <span>{{ __('public.detail.marketing_consent') }}</span>
                            </label>
                        </div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="inline-flex w-full min-h-12 items-center justify-center rounded-xl bg-[#0D4A3E] px-5 py-2.5 button-md text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98] disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] focus-visible:ring-offset-2"
                        >
                            {{ __('public.detail.submit_viewing') }}
                        </button>
                    </form>
                @endif
            </section>
        </div>
    </div>

    {{-- Similar Properties --}}
    @if ($similarListings->isNotEmpty())
        <section class="space-y-6 border-t border-[#E4DFD5] pt-10">
            <h2 class="heading-5 text-[#0E1111]">{{ __('public.detail.similar_title') }}</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($similarListings as $similar)
                    <x-public.listing-card :listing="$similar" :key="'similar-'.$similar->id" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Fullscreen Interactive Gallery Lightbox --}}
    <div
        x-show="lightboxOpen"
        x-cloak
        class="fixed inset-0 z-[70] flex flex-col justify-between bg-[#0E1111]/95 p-4 sm:p-8 text-white backdrop-blur-lg"
    >
        <div class="flex items-center justify-between gap-4">
            <span class="font-mono caption-2 text-stone-300" dir="ltr">
                <span x-text="lightboxIdx + 1"></span> / <span x-text="photos.length"></span>
            </span>
            <button
                type="button"
                @click="lightboxOpen = false"
                aria-label="{{ __('public.detail.lightbox_close') }}"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white hover:bg-white/20 transition"
            >
                <x-public.icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="relative flex flex-1 items-center justify-center py-4">
            <button
                type="button"
                x-show="photos.length > 1"
                @click="prevPhoto()"
                aria-label="{{ __('public.detail.lightbox_prev') }}"
                class="absolute start-2 z-10 inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-white/20 bg-[#0E1111]/70 text-white hover:bg-[#0D4A3E] transition"
            >
                <x-public.icon name="caret-right" class="h-5 w-5" />
            </button>

            <img
                :src="photos[lightboxIdx]"
                alt="{{ $property->title_ar }}"
                class="max-h-[74vh] max-w-full rounded-2xl object-contain"
            >

            <button
                type="button"
                x-show="photos.length > 1"
                @click="nextPhoto()"
                aria-label="{{ __('public.detail.lightbox_next') }}"
                class="absolute end-2 z-10 inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-white/20 bg-[#0E1111]/70 text-white hover:bg-[#0D4A3E] transition"
            >
                <x-public.icon name="caret-left" class="h-5 w-5" />
            </button>
        </div>

        <div x-show="photos.length > 1" class="flex justify-center gap-2 overflow-x-auto pb-1">
            <template x-for="(src, idx) in photos" :key="idx">
                <button
                    type="button"
                    @click="lightboxIdx = idx"
                    :class="lightboxIdx === idx ? 'border-[#A67C46] opacity-100' : 'border-white/15 opacity-55 hover:opacity-90'"
                    class="h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 transition"
                >
                    <img :src="src" alt="" class="h-full w-full object-cover">
                </button>
            </template>
        </div>
    </div>

    {{-- Sticky Mobile Quick Conversion Bar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-[#E4DFD5] bg-white/95 px-4 py-2.5 backdrop-blur-md lg:hidden">
        <div class="flex items-center gap-2">
            <a
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-[#142E26] px-4 py-2 button-sm text-white hover:bg-[#0D201A] transition"
            >
                <x-public.icon name="whatsapp-logo" class="h-5 w-5" />
                <span>{{ __('public.detail.whatsapp_cta') }}</span>
            </a>
            @if (! $isReserved)
                <a
                    href="#viewing-form"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0E1111] bg-[#0E1111] px-4 py-2 button-sm text-white"
                >
                    {{ __('public.detail.quick_book_viewing') }}
                </a>
            @endif
        </div>
    </div>
</div>
