@php
    $pageTitle = __('public.map.title').' | '.__('navigation.brand_name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $pageTitle }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/maplibre/maplibre-gl.css') }}" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            background: #EFEAE0;
        }
        /* MapLibre expects an LTR container box for accurate marker & canvas transforms */
        #dara-map {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            direction: ltr !important;
            background: #EFEAE0;
        }
        .dara-hud-bar {
            background: rgba(14, 17, 17, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.34);
            backdrop-filter: blur(12px);
        }
        .dara-hud-gold-pill {
            background: rgba(14, 17, 17, 0.92);
            border: 1px solid rgba(189, 145, 81, 0.6);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.34);
            backdrop-filter: blur(12px);
        }
        .dara-bottom-stack {
            position: fixed;
            right: 12px;
            bottom: 14px;
            z-index: 25;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            transition: bottom 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        }
        /* Hide attribution & logo controls cleanly */
        .maplibregl-ctrl-attrib,
        .maplibregl-ctrl-attrib-button,
        .maplibregl-ctrl-logo {
            display: none !important;
        }
        .maplibregl-ctrl-group {
            background: rgba(14, 17, 17, 0.90) !important;
            border: 1px solid rgba(189, 145, 81, 0.40) !important;
            border-radius: 14px !important;
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.35) !important;
            backdrop-filter: blur(12px);
            overflow: hidden;
        }
        .maplibregl-ctrl-group button {
            width: 34px !important;
            height: 34px !important;
            filter: invert(0.92) sepia(0.18) saturate(0.9);
        }
        .maplibregl-ctrl-group button + button {
            border-top: 1px solid rgba(255, 255, 255, 0.14) !important;
        }

        /* Root wrapper has ZERO CSS transform & ZERO margin so MapLibre anchor:bottom stays locked on coordinate across zoom & pitch */
        .dara-marker-root {
            margin: 0;
            padding: 0 0 7px 0;
            background: transparent;
            border: 0;
            cursor: pointer;
            pointer-events: auto;
        }
        .dara-pin-inner {
            direction: rtl;
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 12px;
            background: linear-gradient(135deg, #142E26 0%, #0D201A 100%);
            color: #FAF6EE;
            border: 1.5px solid #BD9151;
            font-family: 'Geist Mono', monospace;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.01em;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.42), 0 0 0 1px rgba(189, 145, 81, 0.25);
            transform-origin: bottom center;
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), background 0.2s, color 0.2s, box-shadow 0.25s;
            white-space: nowrap;
        }
        .dara-pin-inner::after {
            content: '';
            position: absolute;
            bottom: -7px;
            left: 50%;
            transform: translateX(-50%) rotate(45deg);
            width: 11px;
            height: 11px;
            background: #0F231C;
            border-right: 1.5px solid #BD9151;
            border-bottom: 1.5px solid #BD9151;
        }
        .dara-marker-root:hover .dara-pin-inner {
            transform: scale(1.07);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.55), 0 0 14px rgba(189, 145, 81, 0.38);
        }
        .dara-marker-root.is-active {
            z-index: 25;
        }
        .dara-marker-root.is-active .dara-pin-inner {
            background: linear-gradient(135deg, #C99D5B 0%, #BD9151 100%);
            color: #0E1111;
            border-color: #FAF6EE;
            transform: scale(1.14);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.58), 0 0 0 5px rgba(189, 145, 81, 0.28);
        }
        .dara-marker-root.is-active .dara-pin-inner::after {
            background: #BD9151;
            border-right-color: #FAF6EE;
            border-bottom-color: #FAF6EE;
        }
        .dara-marker-root.is-reserved .dara-pin-inner {
            background: linear-gradient(135deg, #57534E 0%, #44403C 100%);
            border-color: #E5DEC9;
        }
        .dara-marker-root.is-reserved .dara-pin-inner::after {
            background: #44403C;
            border-right-color: #E5DEC9;
            border-bottom-color: #E5DEC9;
        }
        .dara-pin-dot {
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #BD9151;
            flex-shrink: 0;
        }
        .dara-marker-root.is-active .dara-pin-dot {
            background: #142E26;
        }
        .dara-marker-root.is-active .dara-pin-dot::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 999px;
            border: 1.5px solid #142E26;
            animation: daraPulse 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }
        @keyframes daraPulse {
            0% { transform: scale(0.8); opacity: 0.9; }
            100% { transform: scale(2.1); opacity: 0; }
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="relative h-full w-full text-[#FAF6EE]">
    <div id="dara-map"></div>

    @unless ($mini)
        {{-- Top Floating HUD: In RTL, pe-* clears the top-left corner for Flutter's refresh & back buttons when embed=1 --}}
        <div @class([
            'pointer-events-none fixed inset-x-0 top-0 z-20 p-2.5 sm:p-4 space-y-2',
            'pe-14 sm:pe-16' => $embed && ! request()->boolean('can_pop'),
            'pe-28 sm:pe-32' => $embed && request()->boolean('can_pop'),
        ])>
            @unless ($embed)
                <div class="dara-hud-bar pointer-events-auto mx-auto flex max-w-7xl items-center justify-between gap-3 rounded-2xl px-3.5 py-2">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5">
                            <x-public.brand-mark variant="mark" tone="light" class="h-9 w-auto" />
                        </a>
                        <span class="hidden sm:inline text-xs text-stone-200 border-s border-white/15 ps-3">{{ __('public.map.title') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('public.sale') }}" class="inline-flex min-h-9 items-center rounded-xl border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20 transition">
                            {{ __('public.nav.sale') }}
                        </a>
                        <a href="{{ route('public.home') }}" class="inline-flex min-h-9 items-center rounded-xl bg-[#BD9151] px-3 py-1.5 text-xs font-bold text-[#0E1111] hover:opacity-95 transition">
                            {{ __('public.nav.home') }}
                        </a>
                    </div>
                </div>
            @endunless

            <div class="mx-auto max-w-7xl space-y-2">
                {{-- Top Row 1: Compact Offer Filter Pills + Live Count Badge --}}
                <div class="pointer-events-auto flex items-center justify-between gap-2">
                    <div id="offer-pills" class="dara-hud-bar flex min-w-0 flex-1 items-center gap-1 overflow-x-auto no-scrollbar rounded-xl p-1">
                        <button type="button" data-offer="all" class="offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-bold bg-[#BD9151] text-[#0E1111]">{{ __('public.map.filters.all') }}</button>
                        <button type="button" data-offer="sale" class="offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-100 hover:bg-white/10">{{ __('public.nav.sale') }}</button>
                        <button type="button" data-offer="installment" class="offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-100 hover:bg-white/10">{{ __('public.nav.installment') }}</button>
                        <button type="button" data-offer="rent" class="offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-100 hover:bg-white/10">{{ __('public.nav.rent') }}</button>
                    </div>
                    <div class="dara-hud-gold-pill shrink-0 rounded-xl px-2.5 py-2 font-mono text-[11px] font-bold text-[#BD9151] whitespace-nowrap">
                        <span id="visible-count">0</span> {{ __('public.map.property_badge') }}
                    </div>
                </div>

                {{-- Top Row 2: Geographic Divisions of Beni Suef Governorate --}}
                <div id="district-pills" class="pointer-events-auto flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5"></div>
            </div>
        </div>

        {{-- Bottom-Right Floating Control Stack: Theme Pill + 3D/2D + Reset --}}
        <div id="bottom-controls-stack" class="dara-bottom-stack pointer-events-none">
            <div class="pointer-events-auto flex items-center gap-1.5">
                <button id="toggle-3d-btn" type="button" class="dara-hud-gold-pill inline-flex min-h-9 items-center justify-center rounded-xl px-3 py-1.5 font-mono text-xs font-bold text-[#BD9151] hover:bg-[#142E26] transition">
                    <span id="toggle-3d-label">3D</span>
                </button>
                <button id="reset-camera-btn" type="button" aria-label="{{ __('public.map.reset_view') }}" title="{{ __('public.map.reset_view') }}" class="dara-hud-bar inline-flex min-h-9 items-center gap-1 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-white/15 transition">
                    <span>↺</span>
                    <span class="hidden sm:inline">{{ __('public.map.reset_view') }}</span>
                </button>
            </div>
            <div class="dara-hud-bar pointer-events-auto flex items-center gap-0.5 rounded-xl p-1">
                <button type="button" data-style="day" class="style-btn rounded-lg px-2.5 py-1.5 text-[11px] font-bold bg-[#BD9151] text-[#0E1111] transition">{{ __('public.map.styles.day') }}</button>
                <button type="button" data-style="dark" class="style-btn rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-stone-100 hover:bg-white/10 transition">{{ __('public.map.styles.dark') }}</button>
                <button type="button" data-style="satellite" class="style-btn rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-stone-100 hover:bg-white/10 transition">{{ __('public.map.styles.satellite') }}</button>
            </div>
        </div>

        {{-- Bottom Cinematic Selected Property Card --}}
        <div id="preview-card-wrap" class="pointer-events-none fixed inset-x-0 bottom-0 z-30 hidden p-3 sm:p-5">
            <div class="dara-hud-gold-pill pointer-events-auto mx-auto max-w-xl rounded-2xl p-3.5 text-[#FAF6EE] shadow-2xl">
                <div class="flex items-center gap-3.5">
                    <img id="preview-img" src="{{ asset('images/editorial/prop-newbs-compound.jpg') }}" alt="" class="h-24 w-24 shrink-0 rounded-xl object-cover border border-white/15">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span id="preview-code" class="font-mono text-xs font-bold text-[#BD9151]"></span>
                            <button id="preview-close" type="button" class="rounded-lg px-2 py-0.5 text-xs text-stone-300 hover:bg-white/10 hover:text-white">✕</button>
                        </div>
                        <h3 id="preview-title" class="truncate text-sm font-bold text-white"></h3>
                        <p id="preview-meta" class="truncate text-xs text-stone-300"></p>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span id="preview-price" class="font-mono text-sm font-bold text-[#BD9151]"></span>
                            <button id="preview-open-btn" type="button" class="inline-flex min-h-9 items-center rounded-xl bg-[#142E26] border border-[#BD9151]/45 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#0D201A] transition">
                                {{ __('public.map.open_property') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- Mini Focus Mode Pill with Orbit Toggle, Quick Theme Cycle & 3D Toggle --}}
        <div class="pointer-events-none fixed inset-x-0 bottom-2.5 z-20 flex items-center justify-between gap-2 px-3">
            <span id="mini-location-badge" class="dara-hud-gold-pill pointer-events-auto truncate rounded-xl px-3 py-1.5 text-xs font-semibold text-white">
                {{ __('public.map.mini_badge') }}
            </span>
            <div class="pointer-events-auto flex shrink-0 items-center gap-1.5">
                <button id="toggle-orbit-btn" type="button" title="{{ __('public.map.orbit_pause') }}" class="dara-hud-bar rounded-xl px-2.5 py-1.5 text-[11px] font-semibold text-[#BD9151]">
                    <span id="toggle-orbit-label">⏸</span>
                </button>
                <button id="mini-style-cycle-btn" type="button" class="dara-hud-bar rounded-xl px-2.5 py-1.5 text-[11px] font-semibold text-[#FAF6EE]">
                    {{ __('public.map.styles.day') }}
                </button>
                <button id="toggle-3d-btn" type="button" class="dara-hud-gold-pill rounded-xl px-2.5 py-1.5 font-mono text-xs font-bold text-[#BD9151]">
                    <span id="toggle-3d-label">3D</span>
                </button>
            </div>
        </div>
    @endunless

    <script src="{{ asset('vendor/maplibre/maplibre-gl.js') }}"></script>
    <script src="{{ asset('vendor/maplibre/pmtiles.js') }}"></script>
    <script>
        (function () {
            const isEmbed = @json($embed);
            const isMini = @json($mini);
            const focusCode = @json($focusCode);
            const styleLabels = @json(__('public.map.styles'));
            const orbitPauseTitle = @json(__('public.map.orbit_pause'));
            const orbitPlayTitle = @json(__('public.map.orbit_play'));
            let activeOffer = @json($initialOffer ?: 'all');
            let activeDistrict = @json($initialDistrict ?: 'all');
            let currentTheme = 'day';
            let previousTheme = 'day';
            let is3D = true;
            let allProperties = [];
            let allDistricts = [];
            let markers = [];
            let selectedProperty = null;
            let dataLoaded = false;
            let baseVectorStyle = null;
            let currentFilteredProps = [];

            // Mini continuous cinematic orbit state
            let orbitActive = Boolean(isMini);
            let orbitFrameId = null;
            let orbitLastTs = null;

            const DEFAULT_CENTER = [31.1120, 29.0620];
            const DEFAULT_ZOOM = 12.6;
            const BENI_SUEF_BOUNDS = [[30.50, 28.66], [31.54, 29.48]];
            const VECTOR_STYLE_URL = 'https://tiles.openfreemap.org/styles/liberty';
            const SATELLITE_STYLE = {
                version: 8,
                sources: {
                    'esri-imagery': {
                        type: 'raster',
                        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                        tileSize: 256,
                        maxzoom: 19
                    }
                },
                layers: [
                    {
                        id: 'esri-imagery-layer',
                        type: 'raster',
                        source: 'esri-imagery',
                        paint: {
                            'raster-saturation': 0.08,
                            'raster-contrast': 0.06
                        }
                    }
                ]
            };

            fetch(VECTOR_STYLE_URL)
                .then((r) => r.ok ? r.json() : null)
                .then((json) => { if (json) baseVectorStyle = json; })
                .catch(() => {});

            if (typeof maplibregl.setRTLTextPlugin === 'function') {
                try {
                    maplibregl.setRTLTextPlugin(@json(asset('vendor/maplibre/mapbox-gl-rtl-text.js')), true);
                } catch (_) {}
            }

            if (window.pmtiles && typeof maplibregl.addProtocol === 'function') {
                try {
                    const pmProtocol = new window.pmtiles.Protocol();
                    maplibregl.addProtocol('pmtiles', pmProtocol.tile);
                } catch (_) {}
            }

            const BENI_SUEF_RING = [
                [31.02, 29.37],
                [31.26, 29.37],
                [31.38, 29.26],
                [31.40, 29.10],
                [31.36, 28.95],
                [31.28, 28.80],
                [31.16, 28.74],
                [30.92, 28.74],
                [30.74, 28.81],
                [30.65, 28.95],
                [30.63, 29.10],
                [30.72, 29.24],
                [30.86, 29.35],
                [31.02, 29.37]
            ];
            const WORLD_OUTER_RING = [
                [-180, -85],
                [180, -85],
                [180, 85],
                [-180, 85],
                [-180, -85]
            ];

            const map = new maplibregl.Map({
                container: 'dara-map',
                style: VECTOR_STYLE_URL,
                center: DEFAULT_CENTER,
                zoom: DEFAULT_ZOOM,
                minZoom: 9.4,
                maxBounds: BENI_SUEF_BOUNDS,
                pitch: 56,
                bearing: -18,
                antialias: true,
                attributionControl: false
            });

            if (!isMini) {
                map.addControl(new maplibregl.NavigationControl({ visualizePitch: true, showCompass: true }), 'bottom-left');
            }

            function ensureOverlayLayers(theme) {
                const isDark = theme === 'dark';

                // 0. Overture Maps Global Buildings PMTiles (Google + Microsoft + OSM merged footprints)
                if (theme !== 'satellite') {
                    if (!map.getSource('overture-buildings-src')) {
                        map.addSource('overture-buildings-src', {
                            type: 'vector',
                            url: 'pmtiles://https://overturemaps-extras-us-west-2.s3.us-west-2.amazonaws.com/tiles/2026-11-18.0/buildings.pmtiles'
                        });
                    }

                    const overtureColorExpr = isDark
                        ? ['interpolate', ['linear'], ['max', ['coalesce', ['get', 'height'], 10], 10], 10, '#1B2523', 24, '#263632', 50, '#364A43']
                        : ['interpolate', ['linear'], ['max', ['coalesce', ['get', 'height'], 10], 10], 10, '#E9E2D3', 24, '#DCD2BD', 50, '#C7B79B'];

                    if (!map.getLayer('overture-buildings-3d')) {
                        const firstSymbolId = (map.getStyle()?.layers || []).find((l) => l.type === 'symbol')?.id;
                        map.addLayer({
                            id: 'overture-buildings-3d',
                            type: 'fill-extrusion',
                            source: 'overture-buildings-src',
                            'source-layer': 'building',
                            minzoom: 12.2,
                            paint: {
                                'fill-extrusion-color': overtureColorExpr,
                                'fill-extrusion-height': ['max', ['coalesce', ['get', 'height'], ['*', ['coalesce', ['get', 'num_floors'], 0], 3.3], 10], 9],
                                'fill-extrusion-base': ['coalesce', ['get', 'min_height'], 0],
                                'fill-extrusion-opacity': 0.92
                            }
                        }, firstSymbolId);
                    } else {
                        map.setPaintProperty('overture-buildings-3d', 'fill-extrusion-color', overtureColorExpr);
                    }
                }

                // 1. Beni Suef Boundary + Outer Mask Veil
                const maskGeoJson = {
                    type: 'Feature',
                    geometry: { type: 'Polygon', coordinates: [WORLD_OUTER_RING, BENI_SUEF_RING] }
                };
                const borderGeoJson = {
                    type: 'Feature',
                    geometry: { type: 'LineString', coordinates: BENI_SUEF_RING }
                };

                if (!map.getSource('beni-suef-mask-src')) {
                    map.addSource('beni-suef-mask-src', { type: 'geojson', data: maskGeoJson });
                }
                if (!map.getSource('beni-suef-border-src')) {
                    map.addSource('beni-suef-border-src', { type: 'geojson', data: borderGeoJson });
                }

                if (!map.getLayer('beni-suef-mask')) {
                    map.addLayer({
                        id: 'beni-suef-mask',
                        type: 'fill',
                        source: 'beni-suef-mask-src',
                        paint: {
                            'fill-color': theme === 'day' ? '#EFEAE0' : '#070B0A',
                            'fill-opacity': theme === 'day' ? 0.86 : 0.88
                        }
                    });
                } else {
                    map.setPaintProperty('beni-suef-mask', 'fill-color', theme === 'day' ? '#EFEAE0' : '#070B0A');
                    map.setPaintProperty('beni-suef-mask', 'fill-opacity', theme === 'day' ? 0.86 : 0.88);
                }

                if (!map.getLayer('beni-suef-border-glow')) {
                    map.addLayer({
                        id: 'beni-suef-border-glow',
                        type: 'line',
                        source: 'beni-suef-border-src',
                        layout: { 'line-cap': 'round', 'line-join': 'round' },
                        paint: { 'line-color': '#BD9151', 'line-width': 7, 'line-opacity': 0.28, 'line-blur': 3 }
                    });
                }
                if (!map.getLayer('beni-suef-border-line')) {
                    map.addLayer({
                        id: 'beni-suef-border-line',
                        type: 'line',
                        source: 'beni-suef-border-src',
                        layout: { 'line-cap': 'round', 'line-join': 'round' },
                        paint: { 'line-color': '#BD9151', 'line-width': 2.4, 'line-opacity': 0.95 }
                    });
                }

                // 2. Ground Anchor Dots under every visible property coordinate (eliminates visual pin drift)
                if (!map.getSource('dara-ground-dots-src')) {
                    map.addSource('dara-ground-dots-src', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features: [] }
                    });
                }
                if (!map.getLayer('dara-ground-dots-halo')) {
                    map.addLayer({
                        id: 'dara-ground-dots-halo',
                        type: 'circle',
                        source: 'dara-ground-dots-src',
                        paint: {
                            'circle-radius': ['case', ['get', 'active'], 14, 9],
                            'circle-color': '#BD9151',
                            'circle-opacity': ['case', ['get', 'active'], 0.36, 0.22]
                        }
                    });
                }
                if (!map.getLayer('dara-ground-dots-core')) {
                    map.addLayer({
                        id: 'dara-ground-dots-core',
                        type: 'circle',
                        source: 'dara-ground-dots-src',
                        paint: {
                            'circle-radius': ['case', ['get', 'active'], 5.5, 4],
                            'circle-color': ['case', ['get', 'active'], '#BD9151', '#142E26'],
                            'circle-stroke-color': '#FAF6EE',
                            'circle-stroke-width': 1.5
                        }
                    });
                }

                // 3. Inspected (hovered/clicked) Building Outline in full map
                if (!map.getSource('inspect-building-src')) {
                    map.addSource('inspect-building-src', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features: [] }
                    });
                }
                if (!map.getLayer('inspect-building-fill')) {
                    map.addLayer({
                        id: 'inspect-building-fill',
                        type: 'fill-extrusion',
                        source: 'inspect-building-src',
                        paint: {
                            'fill-extrusion-color': '#1F5142',
                            'fill-extrusion-height': ['max', ['coalesce', ['get', 'height'], 12], 12],
                            'fill-extrusion-base': 0,
                            'fill-extrusion-opacity': 0.85
                        }
                    });
                }

                // 4. Selected Property Building Highlight (Satin Gold 3D Building Extrusion + Roof Outline)
                if (!map.getSource('selected-building-src')) {
                    map.addSource('selected-building-src', {
                        type: 'geojson',
                        data: { type: 'FeatureCollection', features: [] }
                    });
                }
                if (!map.getLayer('selected-building-halo')) {
                    map.addLayer({
                        id: 'selected-building-halo',
                        type: 'line',
                        source: 'selected-building-src',
                        paint: {
                            'line-color': '#BD9151',
                            'line-width': 8,
                            'line-opacity': 0.42,
                            'line-blur': 3
                        }
                    });
                }
                if (!map.getLayer('selected-building-3d')) {
                    map.addLayer({
                        id: 'selected-building-3d',
                        type: 'fill-extrusion',
                        source: 'selected-building-src',
                        paint: {
                            'fill-extrusion-color': '#BD9151',
                            'fill-extrusion-height': ['max', ['coalesce', ['get', 'height'], 14], 14],
                            'fill-extrusion-base': 0,
                            'fill-extrusion-opacity': 0.96
                        }
                    });
                }
                if (!map.getLayer('selected-building-outline')) {
                    map.addLayer({
                        id: 'selected-building-outline',
                        type: 'line',
                        source: 'selected-building-src',
                        paint: {
                            'line-color': '#FAF6EE',
                            'line-width': 2.2,
                            'line-opacity': 0.95
                        }
                    });
                }
            }

            function tuneArchitecturalStyle(theme) {
                const mapEl = document.getElementById('dara-map');
                if (mapEl) {
                    mapEl.style.background = theme === 'day' ? '#EFEAE0' : '#0B1110';
                }

                try {
                    map.setLight({
                        anchor: 'viewport',
                        color: theme === 'dark' ? '#F3DFC1' : '#FFFFFF',
                        intensity: theme === 'dark' ? 0.55 : 0.44,
                        position: [1.4, 130, 38]
                    });
                } catch (_) {}

                if (theme === 'satellite') {
                    return;
                }

                const style = map.getStyle();
                if (!style || !Array.isArray(style.layers)) return;

                const isDark = theme === 'dark';
                let buildingSource = null;
                let hasExtrusionLayer = false;

                for (const layer of style.layers) {
                    const id = (layer.id || '').toLowerCase();
                    if (id.startsWith('beni-suef-') || id.startsWith('dara-') || id.startsWith('overture-') || id.startsWith('selected-building-') || id.startsWith('inspect-building-')) {
                        continue;
                    }

                    if ((layer['source-layer'] || '').toLowerCase() === 'building' && layer.source) {
                        buildingSource = layer.source;
                    }

                    try {
                        if (layer.type === 'background') {
                            map.setPaintProperty(layer.id, 'background-color', isDark ? '#0D1312' : '#EFEAE0');
                        } else if (layer.type === 'fill-extrusion') {
                            hasExtrusionLayer = true;
                            // Hide incomplete OSM building-3d to avoid z-fighting with Overture 3D buildings
                            try { map.setLayoutProperty(layer.id, 'visibility', 'none'); } catch (_) {}
                        } else if (layer.type === 'fill') {
                            map.setPaintProperty(layer.id, 'fill-color', isDark ? '#111816' : '#EFEAE0');

                            if (id.includes('water')) {
                                map.setPaintProperty(layer.id, 'fill-color', isDark ? '#081D1A' : '#A9C9C3');
                            } else if (id.includes('park') || id.includes('wood') || id.includes('grass') || id.includes('garden') || id.includes('green') || id.includes('cemetery')) {
                                map.setPaintProperty(layer.id, 'fill-color', isDark ? '#11221C' : '#DAE5D8');
                            } else if (id.includes('residential') || id.includes('suburb') || id.includes('quarter')) {
                                map.setPaintProperty(layer.id, 'fill-color', isDark ? '#121A18' : '#ECE6D8');
                            } else if (id.includes('building')) {
                                map.setPaintProperty(layer.id, 'fill-color', isDark ? '#1B2623' : '#E2DAC9');
                            }
                        } else if (layer.type === 'line' && (id.includes('road') || id.includes('street') || id.includes('highway') || id.includes('tunnel') || id.includes('bridge') || id.includes('path'))) {
                            if (id.includes('casing')) {
                                map.setPaintProperty(layer.id, 'line-color', isDark ? '#090D0C' : '#CFC5B1');
                            } else if (id.includes('motorway') || id.includes('trunk') || id.includes('primary')) {
                                map.setPaintProperty(layer.id, 'line-color', isDark ? '#59482F' : '#E6D6B8');
                            } else {
                                map.setPaintProperty(layer.id, 'line-color', isDark ? '#25312E' : '#FCFBF8');
                            }
                        } else if (layer.type === 'symbol') {
                            if (layer.paint && Object.prototype.hasOwnProperty.call(layer.paint, 'text-color')) {
                                map.setPaintProperty(layer.id, 'text-color', isDark ? '#DED6C6' : '#1F2925');
                                map.setPaintProperty(layer.id, 'text-halo-color', isDark ? '#0B1110' : '#FAF6EE');
                                map.setPaintProperty(layer.id, 'text-halo-width', 1.3);
                            }
                        }
                    } catch (_) {}
                }

                // Fallback unified 3D building layer if neither Overture nor style extrusion is present
                if (false && !hasExtrusionLayer && buildingSource && !map.getLayer('dara-all-buildings-3d')) {
                    try {
                        map.addLayer({
                            id: 'dara-all-buildings-3d',
                            type: 'fill-extrusion',
                            source: buildingSource,
                            'source-layer': 'building',
                            minzoom: 12.2,
                            paint: {
                                'fill-extrusion-color': isDark ? '#1F2B28' : '#E2DAC9',
                                'fill-extrusion-height': ['max', ['coalesce', ['get', 'render_height'], 0], 11],
                                'fill-extrusion-base': 0,
                                'fill-extrusion-opacity': 0.90
                            }
                        });
                    } catch (_) {}
                }
            }

            function makeFallbackBuildingFeature(lng, lat) {
                // ~18m x 14m architectural block centered at exact coordinate
                const dLng = 0.00010;
                const dLat = 0.000075;
                return {
                    type: 'Feature',
                    properties: { height: 15 },
                    geometry: {
                        type: 'Polygon',
                        coordinates: [[
                            [lng - dLng, lat - dLat],
                            [lng + dLng, lat - dLat],
                            [lng + dLng, lat + dLat],
                            [lng - dLng, lat + dLat],
                            [lng - dLng, lat - dLat]
                        ]]
                    }
                };
            }

            function inspectRing(ring, targetLng, targetLat) {
                if (!Array.isArray(ring) || ring.length < 3 || ring.length > 48) return null;
                let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
                let sumX = 0, sumY = 0;
                for (const pt of ring) {
                    const x = pt[0], y = pt[1];
                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                    sumX += x;
                    sumY += y;
                }
                // Reject any merged block ring (> ~55m span) so only a single building footprint can match
                if ((maxX - minX) > 0.00055 || (maxY - minY) > 0.00055) {
                    return null;
                }
                const cx = sumX / ring.length;
                const cy = sumY / ring.length;
                const distSq = (cx - targetLng) ** 2 + (cy - targetLat) ** 2;
                return { distSq };
            }

            function extractSingleNearestPolygon(features, lng, lat) {
                if (!Array.isArray(features) || !features.length) return null;

                let bestFeature = null;
                let bestDistSq = Infinity;
                const maxDistSq = 0.00045 ** 2; // ~45m

                for (const f of features) {
                    if (!f.geometry || !f.geometry.coordinates) continue;
                    const baseH = Number(f.properties?.render_height || f.properties?.height || 12);

                    const candidateRings = [];
                    if (f.geometry.type === 'Polygon') {
                        for (const r of f.geometry.coordinates) {
                            candidateRings.push(r);
                        }
                    } else if (f.geometry.type === 'MultiPolygon') {
                        for (const polyCoords of f.geometry.coordinates) {
                            if (Array.isArray(polyCoords) && polyCoords[0]) {
                                candidateRings.push(polyCoords[0]);
                            }
                        }
                    }

                    for (const ring of candidateRings) {
                        const info = inspectRing(ring, lng, lat);
                        if (info && info.distSq < bestDistSq && info.distSq <= maxDistSq) {
                            bestDistSq = info.distSq;
                            bestFeature = {
                                type: 'Feature',
                                properties: { height: Math.max(baseH, 12) + 4 },
                                geometry: { type: 'Polygon', coordinates: [ring] }
                            };
                        }
                    }
                }

                return bestFeature;
            }

            function queryNearestBuildingFeature(lng, lat) {
                const candidateLayers = ['overture-buildings-3d', 'building-3d', 'building']
                    .filter((id) => Boolean(map.getLayer(id)));
                if (!candidateLayers.length) return null;

                const pt = map.project([lng, lat]);
                const box = [[pt.x - 18, pt.y - 18], [pt.x + 18, pt.y + 18]];
                let features = [];
                try {
                    features = map.queryRenderedFeatures(box, { layers: candidateLayers });
                } catch (_) {
                    return null;
                }
                return extractSingleNearestPolygon(features, lng, lat);
            }

            function highlightPropertyBuilding(prop) {
                const src = map.getSource('selected-building-src');
                if (!src) return;
                if (!prop) {
                    src.setData({ type: 'FeatureCollection', features: [] });
                    return;
                }

                const realBuilding = queryNearestBuildingFeature(prop.longitude, prop.latitude);
                src.setData({
                    type: 'FeatureCollection',
                    features: [realBuilding || makeFallbackBuildingFeature(prop.longitude, prop.latitude)]
                });
            }

            function updateGroundDots() {
                const src = map.getSource('dara-ground-dots-src');
                if (!src) return;
                src.setData({
                    type: 'FeatureCollection',
                    features: currentFilteredProps.map((p) => ({
                        type: 'Feature',
                        properties: {
                            active: Boolean(selectedProperty && selectedProperty.listing_id === p.listing_id)
                        },
                        geometry: { type: 'Point', coordinates: [p.longitude, p.latitude] }
                    }))
                });
            }

            function syncOrbitUi() {
                const btn = document.getElementById('toggle-orbit-btn');
                const label = document.getElementById('toggle-orbit-label');
                if (btn) btn.title = orbitActive ? orbitPauseTitle : orbitPlayTitle;
                if (label) label.textContent = orbitActive ? '⏸' : '▶';
            }

            function startMiniOrbit() {
                if (!isMini || !orbitActive || orbitFrameId !== null) return;
                orbitLastTs = performance.now();
                function step(ts) {
                    if (!orbitActive) {
                        orbitFrameId = null;
                        return;
                    }
                    const dt = Math.min((ts - (orbitLastTs || ts)) / 1000, 0.1);
                    orbitLastTs = ts;
                    if (!map.isMoving() && !map.isEasing()) {
                        map.setBearing((map.getBearing() + dt * 7) % 360);
                    }
                    orbitFrameId = requestAnimationFrame(step);
                }
                orbitFrameId = requestAnimationFrame(step);
            }

            function stopMiniOrbit() {
                orbitActive = false;
                if (orbitFrameId !== null) {
                    cancelAnimationFrame(orbitFrameId);
                    orbitFrameId = null;
                }
                syncOrbitUi();
            }

            function syncStyleButtons() {
                document.querySelectorAll('.style-btn').forEach((b) => {
                    const isSel = b.dataset.style === currentTheme;
                    b.className = isSel
                        ? 'style-btn rounded-lg px-2.5 py-1.5 text-[11px] font-bold bg-[#BD9151] text-[#0E1111] transition'
                        : 'style-btn rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-stone-100 hover:bg-white/10 transition';
                });
                const miniCycle = document.getElementById('mini-style-cycle-btn');
                if (miniCycle) {
                    miniCycle.textContent = styleLabels[currentTheme] || currentTheme;
                }
            }

            function applyTheme(theme) {
                if (theme === currentTheme) return;
                previousTheme = currentTheme;
                currentTheme = theme;
                syncStyleButtons();

                if (theme === 'satellite') {
                    map.setStyle(SATELLITE_STYLE, { diff: false });
                } else if (baseVectorStyle) {
                    map.setStyle(JSON.parse(JSON.stringify(baseVectorStyle)), { diff: false });
                } else {
                    map.setStyle(VECTOR_STYLE_URL, { diff: false });
                }
            }

            map.on('style.load', function () {
                tuneArchitecturalStyle(currentTheme);
                ensureOverlayLayers(currentTheme);
                if (!dataLoaded) {
                    dataLoaded = true;
                    loadMapData();
                } else {
                    renderMarkers();
                    highlightPropertyBuilding(selectedProperty);
                }
            });

            // Re-match exact building footprint once streamed vector tiles settle after flyTo
            map.on('idle', function () {
                if (selectedProperty) {
                    highlightPropertyBuilding(selectedProperty);
                }
            });

            // Click directly on any building in full map to inspect its 3D footprint
            if (!isMini) {
                map.on('click', function (e) {
                    const layers = ['overture-buildings-3d', 'building-3d', 'building'].filter((id) => Boolean(map.getLayer(id)));
                    const src = map.getSource('inspect-building-src');
                    if (!src || !layers.length) return;
                    const feats = map.queryRenderedFeatures(e.point, { layers });
                    const single = extractSingleNearestPolygon(feats, e.lngLat.lng, e.lngLat.lat);
                    if (single) {
                        single.properties.height = Math.max(Number(single.properties.height || 14) - 2, 12);
                        src.setData({ type: 'FeatureCollection', features: [single] });
                    } else {
                        src.setData({ type: 'FeatureCollection', features: [] });
                    }
                });
            }

            // Pause auto-orbit cleanly on user interaction in mini mode
            if (isMini) {
                ['mousedown', 'touchstart', 'wheel'].forEach((evt) => {
                    map.on(evt, () => {
                        if (orbitActive) stopMiniOrbit();
                    });
                });
            }

            function navigateToProperty(prop) {
                if (!prop) return;
                if (isEmbed && window.DaraMapChannel && typeof window.DaraMapChannel.postMessage === 'function') {
                    window.DaraMapChannel.postMessage(JSON.stringify({
                        type: 'open_listing',
                        code: prop.code,
                        offer_type: prop.offer_type,
                        title_ar: prop.title_ar
                    }));
                    return;
                }
                if (prop.url) {
                    window.top.location.href = prop.url;
                }
            }

            function setPreviewCardVisible(visible) {
                const wrap = document.getElementById('preview-card-wrap');
                const stack = document.getElementById('bottom-controls-stack');
                if (wrap) {
                    wrap.classList.toggle('hidden', !visible);
                }
                if (stack) {
                    stack.style.bottom = visible ? '156px' : '';
                }
            }

            function selectPropertyCinematic(prop, openImmediatelyOnSecondTap = true) {
                if (openImmediatelyOnSecondTap && selectedProperty && selectedProperty.listing_id === prop.listing_id) {
                    navigateToProperty(prop);
                    return;
                }

                selectedProperty = prop;
                markers.forEach((m) => {
                    m.el.classList.toggle('is-active', m.prop.listing_id === prop.listing_id);
                });
                updateGroundDots();
                highlightPropertyBuilding(prop);

                const currentBearing = map.getBearing();
                map.flyTo({
                    center: [prop.longitude, prop.latitude],
                    zoom: isMini ? 17.5 : 17.3,
                    pitch: is3D ? (isMini ? 62 : 64) : 0,
                    bearing: is3D ? currentBearing + 18 : 0,
                    speed: 1.25,
                    curve: 1.4,
                    essential: true
                });

                if (isMini) {
                    const badge = document.getElementById('mini-location-badge');
                    if (badge) {
                        badge.textContent = `${prop.location_name_ar} • ${prop.code}`;
                    }
                    if (orbitActive) {
                        map.once('moveend', () => startMiniOrbit());
                    }
                    return;
                }

                const img = document.getElementById('preview-img');
                const code = document.getElementById('preview-code');
                const title = document.getElementById('preview-title');
                const meta = document.getElementById('preview-meta');
                const price = document.getElementById('preview-price');

                if (prop.cover_image) img.src = prop.cover_image;
                code.textContent = `${prop.code} • ${prop.offer_type_label}`;
                title.textContent = prop.title_ar;
                meta.textContent = `${prop.location_name_ar} • ${Number(prop.area_sqm).toFixed(0)} م²`;
                price.textContent = `${Number(prop.asking_price).toLocaleString('en-US')} ج.م`;
                setPreviewCardVisible(true);
            }

            function renderMarkers() {
                markers.forEach((m) => m.marker.remove());
                markers = [];

                currentFilteredProps = allProperties.filter((p) => {
                    if (isMini && focusCode) {
                        return p.code === focusCode;
                    }
                    if (activeOffer === 'sale' && p.offer_type !== 'sale') return false;
                    if (activeOffer === 'rent' && p.offer_type !== 'rent') return false;
                    if (activeOffer === 'installment' && !(p.offer_type === 'sale' && p.accepts_installments)) return false;
                    if (activeDistrict !== 'all') {
                        if (p.location_slug !== activeDistrict && p.parent_location_slug !== activeDistrict) {
                            return false;
                        }
                    }
                    return true;
                });

                const countEl = document.getElementById('visible-count');
                if (countEl) {
                    countEl.textContent = String(currentFilteredProps.length);
                }

                updateGroundDots();

                for (const prop of currentFilteredProps) {
                    const root = document.createElement('div');
                    const isSelected = selectedProperty && selectedProperty.listing_id === prop.listing_id;
                    root.className = 'dara-marker-root'
                        + (prop.is_reserved ? ' is-reserved' : '')
                        + (isSelected ? ' is-active' : '');

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'dara-pin-inner';
                    btn.innerHTML = `<span class="dara-pin-dot"></span><span>${prop.price_short}</span>`;
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        selectPropertyCinematic(prop, true);
                    });

                    root.appendChild(btn);

                    const marker = new maplibregl.Marker({ element: root, anchor: 'bottom', offset: [0, 0] })
                        .setLngLat([prop.longitude, prop.latitude])
                        .addTo(map);

                    markers.push({ marker, el: root, prop });
                }
            }

            function buildDistrictPills() {
                const container = document.getElementById('district-pills');
                if (!container) return;

                const featuredSlugs = [
                    'all',
                    'beni-suef-city',
                    'new-beni-suef',
                    'hay-el-zohour',
                    'corniche',
                    'moqbel',
                    'district-1',
                    'al-wasta',
                    'nasser',
                    'biba',
                    'ihnasya',
                    'sumusta',
                    'al-fashn'
                ];

                const bySlug = new Map(allDistricts.map((d) => [d.slug, d]));
                const items = [{
                    slug: 'all',
                    name_ar: @json(__('public.map.filters.all_districts')),
                    latitude: 29.0620,
                    longitude: 31.1120,
                    map_zoom: 12.6,
                    count: allProperties.length
                }];
                for (const slug of featuredSlugs) {
                    if (slug === 'all') continue;
                    const found = bySlug.get(slug);
                    if (found) items.push(found);
                }

                container.innerHTML = '';
                for (const d of items) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.district = d.slug;
                    const active = activeDistrict === d.slug;
                    btn.className = `inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold backdrop-blur-md transition ${
                        active
                            ? 'border-[#BD9151] bg-[#142E26] text-white shadow-md'
                            : 'border-white/20 bg-[#0E1111] text-stone-100 hover:bg-[#142E26]'
                    }`;
                    if (!active) {
                        btn.style.background = 'rgba(14, 17, 17, 0.90)';
                    }
                    const countSuffix = Number(d.count || 0) > 0
                        ? `<span class="rounded-full bg-[#BD9151]/25 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#BD9151]">${d.count}</span>`
                        : '';
                    btn.innerHTML = `<span>${d.name_ar}</span>${countSuffix}`;
                    btn.addEventListener('click', () => {
                        activeDistrict = d.slug;
                        buildDistrictPills();
                        renderMarkers();
                        map.flyTo({
                            center: [d.longitude, d.latitude],
                            zoom: d.map_zoom || 13.8,
                            pitch: is3D ? 56 : 0,
                            bearing: is3D ? -15 : 0,
                            speed: 1.2,
                            essential: true
                        });
                    });
                    container.appendChild(btn);
                }
            }

            async function loadMapData() {
                try {
                    const res = await fetch('/api/v1/map/properties');
                    const json = await res.json();
                    const data = json.data || {};
                    allProperties = data.properties || [];
                    allDistricts = data.districts || [];

                    if (!isMini) {
                        buildDistrictPills();
                    }
                    renderMarkers();

                    if (focusCode) {
                        const target = allProperties.find((p) => p.code === focusCode);
                        if (target) {
                            selectPropertyCinematic(target, false);
                        }
                    }
                } catch (err) {
                    console.error('Map load failed', err);
                }
            }

            // Wire controls
            document.querySelectorAll('.offer-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    activeOffer = btn.dataset.offer || 'all';
                    document.querySelectorAll('.offer-btn').forEach((b) => {
                        const isSel = b === btn;
                        b.className = isSel
                            ? 'offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-bold bg-[#BD9151] text-[#0E1111]'
                            : 'offer-btn shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-100 hover:bg-white/10';
                    });
                    renderMarkers();
                });
            });

            document.querySelectorAll('.style-btn').forEach((btn) => {
                btn.addEventListener('click', () => applyTheme(btn.dataset.style || 'day'));
            });

            const miniCycleBtn = document.getElementById('mini-style-cycle-btn');
            if (miniCycleBtn) {
                const order = ['day', 'dark', 'satellite'];
                miniCycleBtn.addEventListener('click', () => {
                    const idx = order.indexOf(currentTheme);
                    applyTheme(order[(idx + 1) % order.length]);
                });
            }

            const orbitBtn = document.getElementById('toggle-orbit-btn');
            if (orbitBtn) {
                syncOrbitUi();
                orbitBtn.addEventListener('click', () => {
                    if (orbitActive) {
                        stopMiniOrbit();
                    } else {
                        orbitActive = true;
                        syncOrbitUi();
                        startMiniOrbit();
                    }
                });
            }

            const toggleBtn = document.getElementById('toggle-3d-btn');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    is3D = !is3D;
                    const label = document.getElementById('toggle-3d-label');
                    if (label) label.textContent = is3D ? '3D' : '2D';
                    map.easeTo({ pitch: is3D ? 58 : 0, bearing: is3D ? -18 : 0, duration: 700 });
                });
            }

            const resetBtn = document.getElementById('reset-camera-btn');
            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    activeDistrict = 'all';
                    selectedProperty = null;
                    setPreviewCardVisible(false);
                    highlightPropertyBuilding(null);
                    buildDistrictPills();
                    renderMarkers();
                    map.flyTo({ center: DEFAULT_CENTER, zoom: DEFAULT_ZOOM, pitch: is3D ? 56 : 0, bearing: -18, duration: 1200 });
                });
            }

            const closeBtn = document.getElementById('preview-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    selectedProperty = null;
                    setPreviewCardVisible(false);
                    highlightPropertyBuilding(null);
                    markers.forEach((m) => m.el.classList.remove('is-active'));
                    updateGroundDots();
                });
            }

            const openBtn = document.getElementById('preview-open-btn');
            if (openBtn) {
                openBtn.addEventListener('click', () => navigateToProperty(selectedProperty));
            }
        })();
    </script>
</body>
</html>
