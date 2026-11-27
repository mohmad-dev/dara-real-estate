<div
    x-data="{
        map: null,
        marker: null,
        lat: $wire.entangle('data.latitude'),
        lng: $wire.entangle('data.longitude'),
        initPicker() {
            const loadAssets = () => {
                if (!document.getElementById('dara-maplibre-css')) {
                    const link = document.createElement('link');
                    link.id = 'dara-maplibre-css';
                    link.rel = 'stylesheet';
                    link.href = '/vendor/maplibre/maplibre-gl.css';
                    document.head.appendChild(link);
                }

                if (window.maplibregl) {
                    this.mountMap();
                    return;
                }

                const script = document.createElement('script');
                script.src = '/vendor/maplibre/maplibre-gl.js';
                script.onload = () => this.mountMap();
                document.head.appendChild(script);
            };

            loadAssets();
        },
        mountMap() {
            if (!window.maplibregl || this.map) {
                return;
            }

            const defaultLng = 31.0978;
            const defaultLat = 29.0661;
            const startLng = this.lng && !isNaN(parseFloat(this.lng)) ? parseFloat(this.lng) : defaultLng;
            const startLat = this.lat && !isNaN(parseFloat(this.lat)) ? parseFloat(this.lat) : defaultLat;

            this.map = new window.maplibregl.Map({
                container: this.$refs.mapContainer,
                style: 'https://tiles.openfreemap.org/styles/positron',
                center: [startLng, startLat],
                zoom: this.lat && this.lng ? 15 : 12.5,
                maxBounds: [[30.65, 28.72], [31.55, 29.42]],
                attributionControl: false,
            });

            this.map.addControl(new window.maplibregl.NavigationControl({ showCompass: false }), 'top-left');

            if (this.lat && this.lng && !isNaN(startLat) && !isNaN(startLng)) {
                this.placeMarker(startLng, startLat);
            }

            this.map.on('click', (e) => {
                const nextLat = e.lngLat.lat.toFixed(7);
                const nextLng = e.lngLat.lng.toFixed(7);
                this.lat = nextLat;
                this.lng = nextLng;
                this.placeMarker(e.lngLat.lng, e.lngLat.lat);
            });
        },
        placeMarker(lng, lat) {
            if (!this.map || !window.maplibregl) {
                return;
            }
            if (!this.marker) {
                this.marker = new window.maplibregl.Marker({ color: '#142E26', draggable: true })
                    .setLngLat([lng, lat])
                    .addTo(this.map);

                this.marker.on('dragend', () => {
                    const pos = this.marker.getLngLat();
                    this.lat = pos.lat.toFixed(7);
                    this.lng = pos.lng.toFixed(7);
                });
            } else {
                this.marker.setLngLat([lng, lat]);
            }
        }
    }"
    x-init="initPicker()"
    class="space-y-2"
>
    <div class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-300">
        <span class="font-medium">{{ __('properties.properties.fields.map_picker') }}</span>
        <span>{{ __('properties.properties.fields.map_picker_help') }}</span>
    </div>
    <div
        wire:ignore
        x-ref="mapContainer"
        class="h-72 w-full overflow-hidden rounded-xl border border-gray-300 bg-stone-100 dark:border-gray-700"
    ></div>
</div>
