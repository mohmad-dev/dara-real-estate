<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? __('public.seo.home_title') }}</title>
    <meta name="description" content="{{ $metaDescription ?? __('public.seo.home_description') }}">
    <meta property="og:title" content="{{ $title ?? __('public.seo.home_title') }}">
    <meta property="og:description" content="{{ $metaDescription ?? __('public.seo.home_description') }}">
    <meta property="og:type" content="website">
    @if (isset($canonicalUrl))
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
    @endif
    @php
        $resolvedOgImage = (isset($ogImage) && filled($ogImage))
            ? $ogImage
            : asset('images/editorial/hero-nile-architecture.jpg');
    @endphp
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @if (isset($jsonLd))
        <script type="application/ld+json">{!! $jsonLd !!}</script>
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @if (filled(config('brokerage.analytics_script_url')))
        <script defer src="{{ config('brokerage.analytics_script_url') }}"></script>
    @endif
</head>
@php
    $transparentHeroHeader = (bool) ($transparentHeroHeader ?? false);
    $fullBleedMain = (bool) ($fullBleedMain ?? false);
@endphp
<body
    x-data="{
        scrolled: window.scrollY > 40,
        mobileNavOpen: false,
        favorites: JSON.parse(localStorage.getItem('brokerage_favorites') || '[]'),
        compare: JSON.parse(localStorage.getItem('brokerage_compare') || '[]'),
        toggleFavorite(id) {
            id = Number(id);
            const idx = this.favorites.indexOf(id);
            if (idx >= 0) {
                this.favorites.splice(idx, 1);
            } else {
                this.favorites.push(id);
            }
            localStorage.setItem('brokerage_favorites', JSON.stringify(this.favorites));
            window.dispatchEvent(new CustomEvent('brokerage-saved-updated'));
        },
        toggleCompare(id) {
            id = Number(id);
            const idx = this.compare.indexOf(id);
            if (idx >= 0) {
                this.compare.splice(idx, 1);
            } else {
                if (this.compare.length >= 3) {
                    this.compare.shift();
                }
                this.compare.push(id);
            }
            localStorage.setItem('brokerage_compare', JSON.stringify(this.compare));
            window.dispatchEvent(new CustomEvent('brokerage-saved-updated'));
        },
        clearCompare() {
            this.compare = [];
            localStorage.removeItem('brokerage_compare');
            window.dispatchEvent(new CustomEvent('brokerage-saved-updated'));
        },
        hasFavorite(id) {
            return this.favorites.includes(Number(id));
        },
        hasCompare(id) {
            return this.compare.includes(Number(id));
        }
    }"
    @scroll.window="scrolled = window.scrollY > 40"
    x-on:livewire:navigated.window="scrolled = window.scrollY > 40; mobileNavOpen = false"
    @keydown.escape.window="mobileNavOpen = false"
    class="min-h-screen overflow-x-clip bg-[#FAF6EE] text-[#0E1111] antialiased flex flex-col selection:bg-[#142E26] selection:text-white"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:start-4 focus:z-[60] focus:rounded-xl focus:bg-[#0E1111] focus:px-4 focus:py-2 focus:text-white button-sm"
    >
        {{ __('public.nav.skip_to_content') }}
    </a>

    {{-- Scroll-Aware Editorial Navigation Bar --}}
    <header class="fixed inset-x-0 top-4 z-50 px-4">
        <div
            @if ($transparentHeroHeader)
                :class="scrolled ? 'border-[#E4DFD5] bg-white/95 text-[#0E1111] shadow-md' : 'border-white/20 bg-[#0E1111]/60 text-white shadow-none'"
            @endif
            class="mx-auto flex max-w-7xl items-center justify-between gap-4 rounded-2xl border p-2 backdrop-blur-md transition duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] {{ $transparentHeroHeader ? '' : 'border-[#E4DFD5] bg-white/95 text-[#0E1111] shadow-sm' }}"
        >
            <a
                href="{{ route('public.home') }}"
                wire:navigate.hover
                class="flex items-center gap-3 rounded-xl px-2 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26]"
            >
                @if ($transparentHeroHeader)
                    <span x-show="!scrolled" class="inline-flex items-center">
                        <x-public.brand-mark variant="mark" tone="light" class="h-10 sm:h-11 w-auto" />
                    </span>
                    <span x-show="scrolled" x-cloak class="inline-flex items-center">
                        <x-public.brand-mark variant="mark" tone="dark" class="h-10 sm:h-11 w-auto" />
                    </span>
                @else
                    <x-public.brand-mark variant="mark" tone="dark" class="h-10 sm:h-11 w-auto" />
                @endif
                <span class="caption-3 opacity-80 hidden sm:inline border-s border-current/20 ps-3">{{ __('navigation.tagline') }}</span>
            </a>

            <nav aria-label="{{ __('public.nav.menu_toggle') }}" class="hidden lg:flex items-center gap-1">
                @php
                    $navLinks = [
                        ['route' => 'public.sale', 'label' => __('public.nav.sale')],
                        ['route' => 'public.installment', 'label' => __('public.nav.installment')],
                        ['route' => 'public.rent', 'label' => __('public.nav.rent')],
                        ['route' => 'public.map', 'label' => __('public.nav.map')],
                    ];
                @endphp
                @foreach ($navLinks as $item)
                    @php
                        $active = request()->routeIs($item['route']);
                        $isLivewireNav = $item['route'] !== 'public.map';
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isLivewireNav) wire:navigate.hover @endif
                        @if ($active) aria-current="page" @endif
                        @if ($transparentHeroHeader && $active)
                            :class="scrolled ? 'bg-[#0E1111] text-white' : 'bg-white text-[#0E1111]'"
                        @elseif ($transparentHeroHeader)
                            :class="scrolled ? 'text-stone-700 hover:bg-[#EFECE5]' : 'text-stone-100 hover:bg-white/15'"
                        @endif
                        class="inline-flex min-h-11 items-center rounded-xl px-3.5 py-2 button-sm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26] {{ $transparentHeroHeader ? '' : ($active ? 'bg-[#0E1111] text-white' : 'text-stone-700 hover:bg-[#EFECE5]') }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach

                <a
                    href="{{ route('public.favorites') }}"
                    wire:navigate.hover
                    aria-label="{{ __('public.nav.favorites') }}"
                    title="{{ __('public.nav.favorites') }}"
                    @if (request()->routeIs('public.favorites')) aria-current="page" @endif
                    @if ($transparentHeroHeader)
                        :class="scrolled ? 'text-stone-700 hover:bg-[#EFECE5]' : 'text-stone-100 hover:bg-white/15'"
                    @endif
                    class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl px-2.5 py-2 button-sm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26] {{ $transparentHeroHeader ? '' : (request()->routeIs('public.favorites') ? 'bg-[#0E1111] text-white' : 'text-stone-700 hover:bg-[#EFECE5]') }}"
                >
                    <x-public.icon name="heart" class="h-5 w-5" />
                    <span
                        x-show="favorites.length > 0"
                        x-cloak
                        x-text="favorites.length"
                        class="ms-1 inline-flex min-w-5 items-center justify-center rounded-full bg-[#BD9151] px-1.5 py-0.5 caption-3 text-[#0E1111] font-bold"
                    ></span>
                </a>

                <a
                    href="{{ route('owners.submit') }}"
                    wire:navigate.hover
                    @if (request()->routeIs('owners.submit')) aria-current="page" @endif
                    @if ($transparentHeroHeader)
                        :class="scrolled ? 'border-[#E4DFD5] bg-[#F7F5F0] text-[#0E1111] hover:border-[#142E26]' : 'border-white/30 bg-white/10 text-white hover:bg-white/20'"
                    @endif
                    class="inline-flex min-h-11 items-center rounded-xl border px-3.5 py-2 button-sm transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26] {{ $transparentHeroHeader ? '' : 'border-[#E4DFD5] bg-[#F7F5F0] text-[#0E1111] hover:border-[#142E26]' }}"
                >
                    {{ __('public.nav.submit_property') }}
                </a>

                <a
                    href="{{ route('public.contact') }}"
                    wire:navigate.hover
                    @if (request()->routeIs('public.contact')) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-xl bg-[#142E26] px-4 py-2 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#0D201A] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#142E26]"
                >
                    {{ __('public.nav.contact') }}
                </a>
            </nav>

            {{-- Morphing Mobile Menu Toggle --}}
            <button
                type="button"
                @click="mobileNavOpen = !mobileNavOpen"
                :aria-expanded="mobileNavOpen.toString()"
                aria-label="{{ __('public.nav.menu_toggle') }}"
                @if ($transparentHeroHeader)
                    :class="scrolled ? 'border-[#E4DFD5] bg-white text-[#0E1111]' : 'border-white/25 bg-white/10 text-white'"
                @endif
                class="inline-flex lg:hidden min-h-11 min-w-11 items-center justify-center rounded-xl border transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] {{ $transparentHeroHeader ? '' : 'border-[#E4DFD5] bg-white text-[#0E1111]' }}"
            >
                <span class="relative flex h-5 w-5 flex-col items-center justify-center">
                    <span
                        class="absolute h-0.5 w-5 rounded-full bg-current transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                        :class="mobileNavOpen ? 'rotate-45 translate-y-0' : '-translate-y-1.5'"
                    ></span>
                    <span
                        class="absolute h-0.5 w-5 rounded-full bg-current transition-opacity duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                        :class="mobileNavOpen ? 'opacity-0' : 'opacity-100'"
                    ></span>
                    <span
                        class="absolute h-0.5 w-5 rounded-full bg-current transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                        :class="mobileNavOpen ? '-rotate-45 translate-y-0' : 'translate-y-1.5'"
                    ></span>
                </span>
            </button>
        </div>
    </header>

    {{-- Full-Height Mobile Drawer with Staggered Link Entrance --}}
    <div
        x-show="mobileNavOpen"
        x-cloak
        x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-500"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-40 flex flex-col justify-between bg-[#F7F5F0]/95 px-6 pt-24 pb-8 backdrop-blur-xl lg:hidden"
    >
        @php
            $mobileLinks = [
                ['route' => 'public.home', 'label' => __('public.nav.home')],
                ['route' => 'public.sale', 'label' => __('public.nav.sale')],
                ['route' => 'public.installment', 'label' => __('public.nav.installment')],
                ['route' => 'public.rent', 'label' => __('public.nav.rent')],
                ['route' => 'public.map', 'label' => __('public.nav.map')],
                ['route' => 'public.favorites', 'label' => __('public.nav.favorites')],
                ['route' => 'owners.portal', 'label' => __('public.nav.owner_portal')],
                ['route' => 'owners.submit', 'label' => __('public.nav.submit_property')],
                ['route' => 'public.download-app', 'label' => __('public.nav.download_app')],
                ['route' => 'public.contact', 'label' => __('public.nav.contact')],
            ];
        @endphp

        <nav class="grid gap-2">
            @foreach ($mobileLinks as $idx => $item)
                @php
                    $delayMs = min($idx * 60, 360);
                    $active = request()->routeIs($item['route']);
                    $isLivewireNav = !in_array($item['route'], ['public.map', 'public.download-app'], true);
                @endphp
                <a
                    href="{{ route($item['route']) }}"
                    @if ($isLivewireNav) wire:navigate.hover @endif
                    @click="mobileNavOpen = false"
                    @if ($active) aria-current="page" @endif
                    :class="mobileNavOpen ? 'is-open' : ''"
                    style="transition-delay: {{ $delayMs }}ms"
                    class="mobile-nav-link flex min-h-12 items-center justify-between rounded-xl px-4 py-3 title-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] {{ $active ? 'bg-[#0D4A3E] text-white' : 'bg-white border border-[#E4DFD5] text-[#0E1111]' }}"
                >
                    <span>{{ $item['label'] }}</span>
                    @if ($item['route'] === 'public.favorites')
                        <span x-show="favorites.length > 0" x-text="favorites.length" class="rounded-full bg-[#A67C46] px-2 py-0.5 caption-3 text-white"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="flex items-center justify-between border-t border-[#E4DFD5] pt-4 caption-2 text-stone-600">
            <a href="{{ route('public.privacy') }}" @click="mobileNavOpen = false" class="inline-flex min-h-11 items-center hover:text-[#0D4A3E]">{{ __('public.nav.privacy') }}</a>
            <a href="{{ route('public.terms') }}" @click="mobileNavOpen = false" class="inline-flex min-h-11 items-center hover:text-[#0D4A3E]">{{ __('public.nav.terms') }}</a>
        </div>
    </div>

    <main id="main-content" class="w-full flex-1 {{ $fullBleedMain ? '' : 'mx-auto max-w-7xl px-4 pt-24 pb-16 sm:px-6 sm:pt-28' }}">
        {{ $slot }}
    </main>

    {{-- Global Floating Compare Dock Bar --}}
    @if (! request()->routeIs('public.favorites'))
        <div
            x-show="compare.length > 0"
            x-cloak
            x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-400"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="fixed bottom-16 lg:bottom-5 inset-x-0 z-40 flex justify-center px-4 pointer-events-none"
        >
            <div class="pointer-events-auto flex flex-wrap items-center gap-3 rounded-2xl border border-white/15 bg-[#0E1111]/95 px-4 py-2.5 text-white shadow-xl backdrop-blur-md">
                <div class="flex items-center gap-2 caption-3">
                    <x-public.icon name="scales" class="h-4 w-4 text-[#A67C46]" />
                    <span x-text="'{{ __('public.compare_dock.selected_count', ['count' => '__CNT__']) }}'.replace('__CNT__', compare.length)"></span>
                </div>
                <a
                    href="{{ route('public.favorites') }}"
                    wire:navigate.hover
                    class="inline-flex min-h-10 items-center rounded-xl bg-[#142E26] px-4 py-1.5 button-xsm text-white hover:bg-[#0D201A] transition"
                >
                    {{ __('public.compare_dock.compare_now') }}
                </a>
                <button
                    type="button"
                    @click="clearCompare()"
                    class="inline-flex min-h-10 items-center rounded-xl px-2.5 py-1.5 caption-4 text-stone-300 hover:text-white transition"
                >
                    {{ __('public.compare_dock.clear') }}
                </button>
            </div>
        </div>
    @endif

    {{-- Authoritative Obsidian Enterprise Footer --}}
    <footer class="arch-grid-obsidian border-t border-white/10 text-stone-300">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-4">
                    <a href="{{ route('public.home') }}" class="inline-flex items-center text-white">
                        <x-public.brand-mark variant="full" tone="light" class="h-16 w-auto" />
                    </a>
                    <p class="caption-2 leading-relaxed text-stone-400">{{ __('owners.public.common.footer_note') }}</p>
                </div>

                <div class="space-y-2">
                    <p class="title-4 text-white">{{ __('public.nav.buyers_group') }}</p>
                    <ul class="space-y-1 caption-2 text-stone-400">
                        <li><a href="{{ route('public.sale') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.sale') }}</a></li>
                        <li><a href="{{ route('public.installment') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.installment') }}</a></li>
                        <li><a href="{{ route('public.rent') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.rent') }}</a></li>
                        <li><a href="{{ route('public.favorites') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.favorites') }}</a></li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <p class="title-4 text-white">{{ __('public.nav.owners_group') }}</p>
                    <ul class="space-y-1 caption-2 text-stone-400">
                        <li><a href="{{ route('owners.portal') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.owner_portal') }}</a></li>
                        <li><a href="{{ route('owners.submit') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.submit_property') }}</a></li>
                        <li><a href="{{ route('owners.request') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.owner_request') }}</a></li>
                        <li><a href="{{ route('owners.track') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.track_request') }}</a></li>
                        <li><a href="{{ route('public.contact') }}" wire:navigate.hover class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.contact') }}</a></li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <p class="title-4 text-white">{{ __('public.nav.legal_group') }}</p>
                    <ul class="space-y-1 caption-2 text-stone-400">
                        <li><a href="{{ route('public.privacy') }}" class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.privacy') }}</a></li>
                        <li><a href="{{ route('public.terms') }}" class="inline-flex min-h-11 items-center hover:text-white transition duration-300">{{ __('public.nav.terms') }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="mt-10 border-t border-white/10 pt-5 text-center caption-4 text-stone-500">
                {{ __('public.nav.map_attribution') }}
            </div>
        </div>
    </footer>

    <livewire:public.property-matcher-modal />

    @livewireScripts
</body>
</html>
