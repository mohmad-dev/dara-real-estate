@props(['listing'])

@php
    $property = $listing->property;
    $photos = $property->getMedia('public_photos');
    $photosCount = $photos->count();
    $coverMedia = $photos->first();
    $coverUrl = $coverMedia !== null ? $coverMedia->getUrl('card') : null;
    $isReserved = $property->availability_status === \App\Domains\Properties\Enums\AvailabilityStatus::Reserved;
    $isRentedDisclosed = $property->availability_status === \App\Domains\Properties\Enums\AvailabilityStatus::Rented && $listing->discloses_active_tenancy;
    $areaSqm = (float) $property->area_sqm;
    $askingPrice = (float) $listing->asking_price;
    $pricePerSqm = ($listing->offer_type === \App\Domains\Properties\Enums\OfferType::Sale && $areaSqm > 0)
        ? round($askingPrice / $areaSqm)
        : null;
    $detailUrl = route('public.listing.show', [
        'offerType' => $listing->offer_type->value,
        'code' => $property->code,
        'slug' => $property->slug,
    ]);
@endphp

<article class="group flex flex-col overflow-hidden rounded-2xl border border-[#E4DFD5] bg-white transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] hover:-translate-y-0.5 hover:border-[#BD9151]/60 hover:shadow-lg">
    <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#EFECE5]">
        <a
            href="{{ $detailUrl }}"
            wire:navigate.hover
            class="block h-full w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E]"
        >
            @if ($coverUrl !== null)
                <img
                    src="{{ $coverUrl }}"
                    alt="{{ $property->title_ar }}"
                    loading="lazy"
                    class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.04]"
                >
            @else
                <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-[#EFECE5] text-stone-500">
                    <x-public.icon name="buildings" class="h-10 w-10 text-stone-400" />
                    <span class="caption-4 text-stone-600">{{ $property->category->label() }}</span>
                </div>
            @endif
        </a>

        <div class="pointer-events-none absolute inset-x-3 top-3 flex items-start justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="rounded-lg bg-[#0E1111]/85 px-2.5 py-1 caption-3 text-white backdrop-blur-sm">
                    {{ $listing->offer_type->label() }}
                </span>

                @if ($isReserved)
                    <span class="rounded-lg bg-rose-800 px-2.5 py-1 caption-3 text-white">
                        {{ __('public.card.reserved_badge') }}
                    </span>
                @elseif ($isRentedDisclosed)
                    <span class="rounded-lg bg-[#8A622F] px-2.5 py-1 caption-3 text-white">
                        {{ __('public.card.rented_disclosed_badge') }}
                    </span>
                @elseif ($listing->accepts_installments)
                    <span class="rounded-lg bg-[#142E26] px-2.5 py-1 caption-3 text-white">
                        {{ __('public.card.installment_badge') }}
                    </span>
                @endif
            </div>

            <button
                type="button"
                @click.prevent="toggleFavorite({{ $listing->id }})"
                :class="hasFavorite({{ $listing->id }}) ? 'border-[#A67C46] bg-white text-[#A67C46]' : 'border-white/25 bg-[#0E1111]/55 text-white hover:bg-[#0E1111]/80'"
                class="pointer-events-auto inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border backdrop-blur-sm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.95] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                :aria-label="hasFavorite({{ $listing->id }}) ? '{{ __('public.card.favorite_saved') }}' : '{{ __('public.card.favorite_add') }}'"
                :title="hasFavorite({{ $listing->id }}) ? '{{ __('public.card.favorite_saved') }}' : '{{ __('public.card.favorite_add') }}'"
            >
                <span x-show="!hasFavorite({{ $listing->id }})">
                    <x-public.icon name="heart" class="h-4 w-4" />
                </span>
                <span x-show="hasFavorite({{ $listing->id }})" x-cloak>
                    <x-public.icon name="heart-fill" class="h-4 w-4 text-[#A67C46]" />
                </span>
            </button>
        </div>

        @if ($photosCount > 1)
            <div class="pointer-events-none absolute bottom-3 end-3 inline-flex items-center gap-1 rounded-lg bg-[#0E1111]/80 px-2.5 py-1 caption-4 text-white backdrop-blur-sm">
                <x-public.icon name="images" class="h-3.5 w-3.5" />
                <span>{{ __('public.card.photos_count', ['count' => $photosCount]) }}</span>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col space-y-3 p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1 caption-3 text-[#8A622F]">
                <x-public.icon name="map-pin" class="h-3.5 w-3.5" />
                <span>{{ $property->location->name_ar }}</span>
            </span>
            <span class="font-mono caption-4 text-stone-400" dir="ltr">{{ $property->code }}</span>
        </div>

        <h3 class="title-3 font-semibold text-[#0E1111] line-clamp-2">
            <a
                href="{{ $detailUrl }}"
                wire:navigate.hover
                class="transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:text-[#0D4A3E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] rounded"
            >
                {{ $property->title_ar }}
            </a>
        </h3>

        <div class="space-y-1">
            <div class="flex flex-wrap items-baseline gap-2">
                <span class="heading-6 font-mono text-[#142E26]" dir="ltr">
                    {{ number_format($askingPrice) }}
                </span>
                <span class="caption-3 text-[#142E26]">{{ __('public.card.egp') }}</span>
                @if ($listing->rent_period !== null)
                    <span class="caption-4 text-stone-500">/ {{ $listing->rent_period->label() }}</span>
                @endif
                @if ($listing->is_negotiable)
                    <span class="rounded-md bg-[#EFECE5] px-2 py-0.5 caption-5 text-stone-700">
                        {{ __('public.card.negotiable') }}
                    </span>
                @endif
            </div>

            @if ($pricePerSqm !== null)
                <p class="font-mono caption-5 text-stone-500" dir="ltr">
                    {{ __('public.card.price_per_sqm', ['price' => number_format($pricePerSqm)]) }}
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-[#EFECE5] pt-3 caption-4 text-stone-600">
            <span class="inline-flex items-center gap-1">
                <x-public.icon name="ruler" class="h-3.5 w-3.5 text-[#8A622F]" />
                <span>{{ number_format($areaSqm) }} {{ __('public.card.area_unit') }}</span>
            </span>
            @if ($property->rooms_count !== null)
                <span class="inline-flex items-center gap-1">
                    <x-public.icon name="bed" class="h-3.5 w-3.5 text-[#8A622F]" />
                    <span>{{ __('public.card.rooms', ['count' => $property->rooms_count]) }}</span>
                </span>
            @endif
            @if ($property->bathrooms_count !== null)
                <span class="inline-flex items-center gap-1">
                    <x-public.icon name="bath" class="h-3.5 w-3.5 text-[#8A622F]" />
                    <span>{{ __('public.card.bathrooms', ['count' => $property->bathrooms_count]) }}</span>
                </span>
            @endif
            <span class="inline-flex items-center gap-1">
                <x-public.icon name="paint-roller" class="h-3.5 w-3.5 text-[#8A622F]" />
                <span>{{ $property->finishing_status->label() }}</span>
            </span>
        </div>

        <div class="mt-auto flex items-center gap-2 pt-2">
            <a
                href="{{ $detailUrl }}"
                wire:navigate.hover
                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-[#142E26] px-3 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#0D201A] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26] focus-visible:ring-offset-2"
            >
                {{ __('public.card.view_details') }}
            </a>

            <button
                type="button"
                @click="toggleCompare({{ $listing->id }})"
                :class="hasCompare({{ $listing->id }}) ? 'border-[#142E26] bg-[#142E26]/10 text-[#142E26]' : 'border-[#E4DFD5] bg-white text-stone-700 hover:bg-[#EFECE5]'"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border px-3 button-xsm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26]"
            >
                <x-public.icon name="scales" class="h-4 w-4" />
                <span x-text="hasCompare({{ $listing->id }}) ? '{{ __('public.card.compare_added') }}' : '{{ __('public.card.compare_add') }}'">{{ __('public.card.compare_add') }}</span>
            </button>
        </div>
    </div>
</article>
