<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LPJU &amp; Rambu Kabupaten Kebumen</title>
    <meta name="description" content="Kenali layanan pemantauan LPJU dan rambu lalu lintas Kabupaten Kebumen, dan laporkan kerusakannya.">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    @include('components.asset-marker')

    <div class="landing-shell" x-data="publicAssetDirectory()" x-init="init()">
        <header class="landing-nav">
            <div class="landing-nav__bar" data-landing-reveal="nav">
                <a href="{{ route('home') }}" class="auth-brand" aria-label="LPJU dan Rambu Kabupaten Kebumen">
                    <span class="auth-brand__mark auth-brand__mark--nav"><img src="{{ asset('storage/foto/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" onerror="this.remove(); this.parentElement.textContent='KB';"></span>
                    <span><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
                </a>
                <nav class="landing-nav__links" aria-label="Tautan utama">
                    <a href="{{ route('complaints.create') }}" class="landing-nav__aduan">Kirim aduan</a>
                </nav>
            </div>
        </header>

        {{-- Peta aset nyata: marker memakai komponen bersama (warna = status, bentuk = jenis). --}}
        <section class="landing-hero" aria-label="Peta sebaran aset Kabupaten Kebumen">
            <div id="landing-asset-map" class="landing-hero__map landing-map" role="img" aria-label="Peta lokasi aset LPJU dan rambu"></div>
            <div class="landing-veil" aria-hidden="true"></div>

            {{-- Ringkasan angka melayang di atas peta. --}}
            <div class="landing-summary" data-landing-reveal="summary" aria-labelledby="ringkasan-aset">
                <div class="landing-summary__panel">
                    <p id="ringkasan-aset" class="landing-summary__title">Ringkasan aset</p>
                    <p class="landing-summary__meta" x-text="summaryLabel" aria-live="polite">Memuat...</p>

                    <div x-show="loading" class="landing-summary__loading" x-cloak>
                        <span class="landing-spinner" aria-hidden="true"></span>
                        <span>Memuat...</span>
                    </div>

                    <div x-cloak x-show="!loading && error" role="alert" class="landing-summary__error">
                        <p x-text="error"></p>
                        <button type="button" @click="retry()" class="landing-retry">Coba lagi</button>
                    </div>

                    <div x-cloak x-show="!loading && !error && total === 0" class="landing-summary__empty">
                        Belum ada aset yang terdaftar.
                    </div>

                    <div x-cloak x-show="!loading && !error && total > 0" class="landing-stats">
                        <div class="landing-stat">
                            <i class="landing-facts__dot landing-facts__dot--lpju" aria-hidden="true"></i>
                            <span class="landing-stat__value" x-text="display.lpju">0</span>
                            <span class="landing-stat__label">LPJU</span>
                        </div>
                        <div class="landing-stat">
                            <i class="landing-facts__dot landing-facts__dot--rambu" aria-hidden="true"></i>
                            <span class="landing-stat__value" x-text="display.rambu">0</span>
                            <span class="landing-stat__label">Rambu</span>
                        </div>
                    </div>

                    <p x-cloak x-show="!loading && !error && truncated" class="landing-summary__note">
                        Peta menampilkan <span x-text="markerRows">0</span> baris pertama per jenis; total <span x-text="total">0</span>.
                    </p>
                </div>
            </div>

            <div class="landing-hero__content" data-landing-reveal="content">
                <p class="landing-kicker">Layanan publik Kabupaten Kebumen</p>
                <h1 class="landing-title">Lihat kondisi LPJU dan rambu, laporkan kalau ada masalah</h1>
                <p class="landing-lead">
                    Lokasi dan status Lampu Penerangan Jalan Umum (LPJU) serta rambu Kebumen dalam satu peta.
                    Ada yang padam atau rusak? <a href="{{ route('complaints.create') }}">Kirim aduan</a>.
                </p>
            </div>

            <div class="landing-legend" data-landing-reveal="legend">
                <span><i class="auth-legend-dot auth-legend-dot--baik" aria-hidden="true"></i>Baik</span>
                <span><i class="auth-legend-dot auth-legend-dot--perbaikan" aria-hidden="true"></i>Perbaikan</span>
                <span><i class="auth-legend-dot auth-legend-dot--rusak" aria-hidden="true"></i>Rusak</span>
            </div>
        </section>

        <footer class="landing-footer">
            <p class="landing-footer__brand"><strong>LPJU &amp; Rambu Kabupaten Kebumen</strong></p>
            <p class="landing-footer__meta">Sistem pemantauan aset Dinas Perhubungan <span aria-hidden="true">&bull;</span> {{ now()->year }}</p>
        </footer>
    </div>

<script>
function publicAssetDirectory() {
    return {
        loading: true,
        error: '',
        meta: { lpju: 0, rambu: 0 },
        display: { lpju: 0, rambu: 0 },
        rows: { lpju: [], rambu: [] },
        calls: 0,
        markerRows: 0,
        map: null,
        layers: { lpju: null, rambu: null },
        outsideMask: null,
        boundary: null,
        center: [-7.6786, 109.6565],
        markerPage: 500,   // batas halaman endpoint publik (tanpa perubahan API)
        countDuration: 700, // satu reveal, di bawah 1 detik

        get total() { return this.meta.lpju + this.meta.rambu; },
        get loadedRows() { return this.rows.lpju.length + this.rows.rambu.length; },
        get truncated() { return this.loadedRows < this.total; },
        get summaryLabel() { return this.loading ? 'Memuat...' : `${this.total} aset terdaftar`; },
        get reducedMotion() {
            if (typeof window === 'undefined' || !window.matchMedia) return false;
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },

        async init() {
            await Promise.all([this.load(), this.loadBoundary()]);
            this.renderMarkers(true);
        },

        // Batas Kabupaten Kebumen (file statis, sumber OpenStreetMap) dipakai
        // untuk menggelapkan peta di luar kabupaten. Gagal memuat = tanpa mask.
        async loadBoundary() {
            try {
                if (typeof window.fetch !== 'function') return;
                const response = await window.fetch('data/batas-kebumen.geojson');
                if (!response.ok) return;
                this.boundary = await response.json();
            } catch (e) {
                this.boundary = null;
            }
        },

        // Dua jenis panggilan, dua tujuan berbeda:
        // - per_page: 1 → hanya membaca `total` untuk angka ringkasan (ringan).
        // - per_page: 500 → baris untuk marker peta (batas atas endpoint publik).
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const types = ['lpju', 'rambu'];
                this.calls += types.length * 2;

                const [totalsRes, rowsRes] = await Promise.all([
                    Promise.all(types.map((type) => window.axios.get('/api/public/assets', { params: { type, per_page: 1 } }))),
                    Promise.all(types.map((type) => window.axios.get('/api/public/assets', { params: { type, per_page: this.markerPage } }))),
                ]);

                types.forEach((type, index) => {
                    const totalBody = totalsRes[index]?.data ?? totalsRes[index];
                    this.meta[type] = Number(totalBody?.total ?? 0);

                    const rowsBody = rowsRes[index]?.data ?? rowsRes[index];
                    this.rows[type] = Array.isArray(rowsBody?.data) ? rowsBody.data : [];
                });

                this.markerRows = Math.max(this.rows.lpju.length, this.rows.rambu.length);
                this.revealCounts();
            } catch (e) {
                this.meta = { lpju: 0, rambu: 0 };
                this.display = { lpju: 0, rambu: 0 };
                this.rows = { lpju: [], rambu: [] };
                this.markerRows = 0;
                this.error = 'Ringkasan aset gagal dimuat. Periksa koneksi internet lalu coba lagi.';
            } finally {
                this.loading = false;
            }
        },

        retry() { return this.load().then(() => this.renderMarkers(true)); },

        // Satu momen reveal: angka menghitung naik sekali dari 0 ke nilai sebenarnya.
        // Dengan prefers-reduced-motion, angka langsung tampil tanpa menghitung.
        revealCounts() {
            if (this.reducedMotion) {
                this.display = { ...this.meta };
                return;
            }
            const from = { ...this.display };
            const startedAt = Date.now();
            const step = () => {
                const progress = Math.min((Date.now() - startedAt) / this.countDuration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                this.display = {
                    lpju: Math.round(from.lpju + (this.meta.lpju - from.lpju) * eased),
                    rambu: Math.round(from.rambu + (this.meta.rambu - from.rambu) * eased),
                };
                if (progress < 1) window.requestAnimationFrame(step);
            };
            window.requestAnimationFrame(step);
        },

        validCoordinates(asset) {
            const lat = Number.parseFloat(asset.latitude);
            const lng = Number.parseFloat(asset.longitude);
            return Number.isFinite(lat) && Number.isFinite(lng)
                && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
        },

        escapeHtml(value) {
            return String(value ?? '-').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;',
            }[character]));
        },

        fallbackCode(type, id) { return `${type === 'lpju' ? 'LPJU' : 'RAMBU'}-${String(id).padStart(4, '0')}`; },

        // Escaping sama dengan popup peta internal (standar keamanan yang sudah ada).
        popupHtml(asset) {
            const rows = [
                ['Kecamatan', asset.desa?.kecamatan?.kecamatan || asset.desa?.kec_dtks || asset.desa?.desa || '-'],
                ['Alamat', asset.alamat || '-'],
                ['Status', asset.status || '-'],
            ];
            if (asset.type === 'rambu') rows.splice(1, 0, ['Jenis rambu', asset.jenis_rambu || '-']);
            const cells = rows.map(([label, value]) => `<div><dt>${this.escapeHtml(label)}</dt><dd>${this.escapeHtml(value)}</dd></div>`);
            return `<div class="asset-popup">
                <p class="asset-popup__type">${this.escapeHtml(asset.type === 'lpju' ? 'LPJU' : 'Rambu')}</p>
                <p class="asset-popup__code">${this.escapeHtml(asset.kode)}</p>
                <dl>${cells.join('')}</dl>
            </div>`;
        },

        // Gelapkan peta di luar Kabupaten Kebumen menggunakan poligon berlubang.
        // Leaflet memperbarui overlay saat peta digeser atau diperbesar.
        applyOutsideMask() {
            if (!this.map || !this.boundary || this.outsideMask) return;
            const rings = this.boundary.features?.[0]?.geometry?.coordinates;
            if (!Array.isArray(rings?.[0])) return;

            const outside = [[-90, -180], [-90, 180], [90, 180], [90, -180]];
            const inside = rings[0].map(([lng, lat]) => [lat, lng]);
            this.outsideMask = window.Leaflet.polygon([outside, inside], {
                stroke: false,
                fillColor: '#0f172a',
                fillOpacity: 0.42,
                fillRule: 'evenodd',
                interactive: false,
            }).addTo(this.map);

            this.boundaryLine = window.Leaflet.geoJSON(this.boundary, {
                interactive: false,
                style: { color: '#64748b', weight: 1.5, opacity: 0.9, dashArray: '7 5', fill: false },
            }).addTo(this.map);
        },
        renderMarkers(fit) {
            // Tanpa DOM/Leaflet (mis. lingkungan pengujian) cukup dilewati.
            if (typeof document === 'undefined' || !window.Leaflet || !window.assetMarkerIcon) return;
            const node = document.getElementById('landing-asset-map');
            if (!node) return;

            if (!this.map) {
                this.map = window.Leaflet.map(node, {
                    center: this.center,
                    zoom: 11,
                    minZoom: 9,
                    maxZoom: 18,
                    scrollWheelZoom: false,
                    zoomControl: false,
                });
                window.Leaflet.control.zoom({ position: 'bottomright' }).addTo(this.map);
                window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(this.map);
                this.layers.lpju = window.Leaflet.layerGroup().addTo(this.map);
                this.layers.rambu = window.Leaflet.layerGroup().addTo(this.map);
                this.applyOutsideMask();
                window.setTimeout(() => this.map && this.map.invalidateSize(), 120);
            }

            this.layers.lpju.clearLayers();
            this.layers.rambu.clearLayers();

            const points = [];
            for (const type of ['lpju', 'rambu']) {
                for (const asset of this.rows[type]) {
                    if (!this.validCoordinates(asset)) continue;
                    const item = { ...asset, type, kode: asset.qr_code || this.fallbackCode(type, asset.id) };
                    const lat = Number.parseFloat(asset.latitude);
                    const lng = Number.parseFloat(asset.longitude);
                    points.push([lat, lng]);
                    window.Leaflet.marker([lat, lng], {
                        icon: window.assetMarkerIcon(item), // komponen marker bersama
                        title: item.kode,
                        alt: `${type === 'lpju' ? 'LPJU' : 'Rambu'} ${item.kode}`,
                    })
                        .bindTooltip(this.escapeHtml(item.kode), { direction: 'top', offset: [0, -56] })
                        .bindPopup(this.popupHtml(item))
                        .addTo(type === 'lpju' ? this.layers.lpju : this.layers.rambu);
                }
            }

            if (fit) {
                if (points.length) {
                    this.map.fitBounds(window.Leaflet.latLngBounds(points), { padding: [28, 28], maxZoom: 14 });
                } else {
                    this.map.setView(this.center, 11);
                }
            }
        },
    };
}
</script>
</body>
</html>
