<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LPJU &amp; Rambu Kabupaten Kebumen</title>
    <meta name="description" content="Kenali layanan pemantauan LPJU, rambu, dan lampu lalu lintas (APIL) Kabupaten Kebumen, dan laporkan kerusakannya.">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    @include('components.asset-marker')

    {{-- Peta penuh satu layar: semua kontrol mengambang di atas peta dengan panel terang. --}}
    <div class="landing-shell" x-data="publicAssetDirectory()" x-init="init()">
        <section id="landing-asset-map" class="landing-map" aria-label="Peta lokasi aset LPJU, rambu, dan APIL Kabupaten Kebumen"></section>

        <header class="landing-nav">
            <div class="landing-nav__bar" data-landing-reveal="nav">
                <a href="{{ route('home') }}" class="auth-brand" aria-label="LPJU dan Rambu Kabupaten Kebumen">
                    <x-brand-logos nav />
                    <span><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
                </a>
                <nav class="landing-nav__links" aria-label="Tautan utama">
                    <button type="button" @click="howToOpen = true" class="landing-nav__link landing-nav__link--secondary">Cara melapor</button>
                    <a href="{{ route('complaints.track') }}" class="landing-nav__link">Cek aduan</a>
                    <a href="{{ route('complaints.create') }}" class="landing-nav__link landing-nav__aduan">Kirim aduan</a>
                </nav>
            </div>
        </header>

        <aside class="landing-panel" :class="!sheetOpen && 'is-collapsed'" data-landing-reveal="content" aria-labelledby="landing-title">
            <button type="button" class="landing-panel__handle" @click="sheetOpen = !sheetOpen" :aria-expanded="sheetOpen.toString()" aria-controls="landing-panel-body">
                <span class="sr-only" x-text="sheetOpen ? 'Sembunyikan panel' : 'Tampilkan panel'"></span>
            </button>
            <h1 id="landing-title" class="landing-title">Lihat kondisi LPJU, rambu, dan APIL, laporkan kalau ada masalah</h1>

            {{-- Pencarian: cari kode aset atau nama jalan, peta langsung menuju asetnya. --}}
            <div class="landing-search" @click.outside="query = ''" @keydown.escape="query = ''">
                <label for="landing-search-input" class="sr-only">Cari aset di peta</label>
                <div class="landing-search__field">
                    <svg class="landing-search__icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-5.2-5.2M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" /></svg>
                    <input id="landing-search-input" type="search" x-model="query" @focus="sheetOpen = true" @keydown.enter.prevent="searchResults.length && focusResult(searchResults[0])" @keydown.escape="query = ''" class="landing-search__input" placeholder="Cari kode aset atau nama jalan" autocomplete="off" aria-controls="landing-search-results" :aria-expanded="query.trim().length >= 2">
                </div>
                <ul id="landing-search-results" x-cloak x-show="query.trim().length >= 2" class="landing-search__results" aria-label="Hasil pencarian aset">
                    <template x-for="result in searchResults" :key="result.key">
                        <li>
                            <button type="button" class="landing-search__result" @click="focusResult(result)">
                                <span class="landing-search__code" x-text="result.kode"></span>
                                <span class="landing-search__address" x-text="result.alamat || 'Alamat belum tercatat'"></span>
                                <span class="landing-search__status" :class="`landing-search__status--${result.status}`" x-text="statusText(result.status)"></span>
                            </button>
                        </li>
                    </template>
                    <li x-show="!searchResults.length" class="landing-search__empty">Aset tidak ditemukan.</li>
                </ul>
            </div>

            <div id="landing-panel-body" class="landing-panel__body">
                <p class="landing-lead">
                    Lokasi dan status Lampu Penerangan Jalan Umum (LPJU), rambu, dan lampu lalu lintas (APIL) Kebumen dalam satu peta.
                    Ada yang padam atau rusak? Laporkan langsung dari sini, tanpa membuat akun.
                </p>

                <section class="landing-summary" aria-labelledby="ringkasan-aset">
                    <div class="landing-summary__head">
                        <p id="ringkasan-aset" class="landing-summary__title">Ringkasan aset</p>
                        <p class="landing-summary__meta" x-text="summaryLabel" aria-live="polite">Memuat...</p>
                    </div>

                    <div x-show="loading" class="landing-summary__loading" x-cloak>
                        <span class="landing-spinner" aria-hidden="true"></span>
                        <span>Memuat...</span>
                    </div>

                    <div x-cloak x-show="!loading && error" role="alert" class="landing-summary__error">
                        <p x-text="error"></p>
                        <button type="button" @click="retry()" class="landing-retry">Coba lagi</button>
                    </div>

                    <p x-cloak x-show="!loading && !error && total === 0" class="landing-summary__empty">Belum ada aset yang terdaftar.</p>

                    <div x-cloak x-show="!loading && !error && total > 0" class="landing-stats">
                        <div class="landing-stat">
                            <span class="landing-stat__value" x-text="display.lpju">0</span>
                            <span class="landing-stat__label">LPJU</span>
                        </div>
                        <div class="landing-stat">
                            <span class="landing-stat__value" x-text="display.rambu">0</span>
                            <span class="landing-stat__label">Rambu</span>
                        </div>
                        <div class="landing-stat">
                            <span class="landing-stat__value" x-text="display.apil">0</span>
                            <span class="landing-stat__label">APIL</span>
                        </div>
                        <div class="landing-stat landing-stat--rusak">
                            <span class="landing-stat__value" x-text="display.rusak">0</span>
                            <span class="landing-stat__label">Rusak</span>
                        </div>
                    </div>

                    <div x-cloak x-show="!loading && !error && total > 0" class="landing-conditions" aria-label="Kondisi aset">
                        <span><i class="auth-legend-dot auth-legend-dot--baik" aria-hidden="true"></i>Baik <strong x-text="statusCounts.baik">0</strong></span>
                        <span><i class="auth-legend-dot auth-legend-dot--perbaikan" aria-hidden="true"></i>Perbaikan <strong x-text="statusCounts.perbaikan">0</strong></span>
                        <span><i class="auth-legend-dot auth-legend-dot--rusak" aria-hidden="true"></i>Rusak <strong x-text="statusCounts.rusak">0</strong></span>
                    </div>

                    <p x-cloak x-show="!loading && !error && truncated" class="landing-summary__note" x-text="statusLabel"></p>
                </section>

                <div class="landing-actions">
                    <a href="{{ route('complaints.create') }}" class="landing-button">Kirim aduan</a>
                    <button type="button" @click="howToOpen = true" class="landing-button landing-button--ghost">Cara melapor</button>
                </div>
            </div>
        </aside>

        <div class="landing-legend" data-landing-reveal="legend" aria-label="Keterangan warna marker">
            <span><i class="auth-legend-dot auth-legend-dot--baik" aria-hidden="true"></i>Baik</span>
            <span><i class="auth-legend-dot auth-legend-dot--perbaikan" aria-hidden="true"></i>Perbaikan</span>
            <span><i class="auth-legend-dot auth-legend-dot--rusak" aria-hidden="true"></i>Rusak</span>
            <span><i class="legend-complaint-badge" aria-hidden="true"></i>Aduan baru</span>
        </div>

        <x-modal show="howToOpen" close="howToOpen = false" title="Melapor cukup tiga langkah" description="Tanpa membuat akun. Aduan langsung masuk ke petugas Disperkimhub Kebumen." class="max-w-lg">
            <ol class="landing-steps">
                <li><span aria-hidden="true">1</span><div><strong>Temukan asetnya</strong><p>Pindai kode QR yang tertempel di tiang lampu, rambu, atau lampu lalu lintas, atau pilih asetnya dari peta.</p></div></li>
                <li><span aria-hidden="true">2</span><div><strong>Isi formulir aduan</strong><p>Pilih jenis masalah, tulis keterangan singkat, dan lampirkan foto bila ada.</p></div></li>
                <li><span aria-hidden="true">3</span><div><strong>Petugas menindaklanjuti</strong><p>Petugas mengonfirmasi aduan, memperbaiki asetnya, lalu menandainya selesai. Warna marker di peta ikut berubah.</p></div></li>
            </ol>
            <x-slot:footer>
                <button type="button" @click="howToOpen = false" class="landing-button landing-button--ghost mr-auto">Kembali</button>
                <a href="{{ route('complaints.track') }}" class="landing-button landing-button--ghost">Cek status aduan</a>
                <a href="{{ route('complaints.create') }}" class="landing-button">Kirim aduan</a>
            </x-slot:footer>
        </x-modal>

    </div>

<script>
function publicAssetDirectory() {
    // Marker dan cluster Leaflet disimpan di luar state Alpine agar tidak dibungkus proxy reaktif.
    const landingMarkers = new Map();
    let assetLayer = null;

    const types = ['lpju', 'rambu', 'apil'];
    const typeLabels = { lpju: 'LPJU', rambu: 'Rambu', apil: 'APIL' };
    const emptyRows = () => Object.fromEntries(types.map((type) => [type, []]));

    return {
        query: '',
        howToOpen: false,
        // Di ponsel panel menjadi lembar bawah yang mulai diciutkan (judul + pencarian) agar peta terlihat penuh.
        sheetOpen: !(window.matchMedia && window.matchMedia('(max-width: 767px)').matches),
        loading: true,
        error: '',
        meta: { lpju: 0, rambu: 0, apil: 0 },
        display: { lpju: 0, rambu: 0, apil: 0, rusak: 0 },
        rows: emptyRows(),
        calls: 0,
        markerRows: 0,
        map: null,
        center: [-7.6786, 109.6565],
        countDuration: 700, // satu reveal, di bawah 1 detik

        get total() { return types.reduce((sum, type) => sum + this.meta[type], 0); },
        get loadedRows() { return types.reduce((sum, type) => sum + this.rows[type].length, 0); },
        get truncated() { return this.loadedRows < this.total; },
        get summaryLabel() { return this.loading ? 'Memuat...' : `${this.total} aset terdaftar`; },
        get searchResults() {
            const term = this.query.trim().toLowerCase();
            if (term.length < 2) return [];
            const results = [];
            for (const type of types) {
                for (const row of this.rows[type]) {
                    const kode = row.qr_code || this.fallbackCode(type, row.id);
                    if (!kode.toLowerCase().includes(term) && !String(row.alamat || '').toLowerCase().includes(term)) continue;
                    results.push({ key: `${type}-${row.id}`, kode, alamat: row.alamat, status: row.status });
                    if (results.length === 6) return results;
                }
            }
            return results;
        },
        statusText(status) {
            return { baik: 'Baik', perbaikan: 'Perbaikan', rusak: 'Rusak' }[status] || '-';
        },
        focusResult(result) {
            const marker = landingMarkers.get(result.key);
            this.query = '';
            if (!marker || !this.map || !assetLayer) return;
            // Di ponsel panel diciutkan dulu agar aset yang dituju tidak tertutup panel.
            if (window.matchMedia && window.matchMedia('(max-width: 767px)').matches) this.sheetOpen = false;
            // Marker bisa masih tergabung di cluster: perbesar sampai terlihat, baru buka popup.
            assetLayer.zoomToShowLayer(marker, () => marker.openPopup());
        },
        get statusCounts() {
            const counts = { baik: 0, perbaikan: 0, rusak: 0 };
            for (const asset of types.flatMap((type) => this.rows[type])) {
                if (Object.hasOwn(counts, asset.status)) counts[asset.status] += 1;
            }
            return counts;
        },
        get statusLabel() {
            if (this.loading) return 'Memuat...';
            if (this.error) return 'Data kondisi belum bisa ditampilkan.';
            if (this.total === 0) return 'Belum ada aset yang terdaftar.';
            return this.truncated
                ? `Berdasarkan ${this.loadedRows} dari ${this.total} aset terdaftar.`
                : `Berdasarkan ${this.total} aset terdaftar.`;
        },
        get reducedMotion() {
            if (typeof window === 'undefined' || !window.matchMedia) return false;
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },

        async init() {
            await this.load();
            this.renderMarkers(true);
        },

        // Satu panggilan: endpoint peta publik memuat semua aset berkoordinat (cluster
        // membuatnya tetap ringan) sekaligus total terdaftar per jenis untuk angka ringkasan.
        async load() {
            this.loading = true;
            this.error = '';
            try {
                this.calls += 1;
                const response = await window.axios.get('/peta/data');
                const body = response?.data ?? response;
                const rows = Array.isArray(body?.data) ? body.data : [];
                this.meta = Object.fromEntries(types.map((type) => [type, Number(body?.[`total_${type}`] ?? 0)]));
                this.rows = Object.fromEntries(types.map((type) => [type, rows.filter((row) => row.jenis === type)]));

                this.markerRows = Math.max(...types.map((type) => this.rows[type].length));
                this.revealCounts();
            } catch (e) {
                this.meta = { lpju: 0, rambu: 0, apil: 0 };
                this.display = { lpju: 0, rambu: 0, apil: 0, rusak: 0 };
                this.rows = emptyRows();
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
            const target = { ...this.meta, rusak: this.statusCounts.rusak };
            if (this.reducedMotion) {
                this.display = target;
                return;
            }
            const from = { ...this.display };
            const startedAt = Date.now();
            const step = () => {
                const progress = Math.min((Date.now() - startedAt) / this.countDuration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                this.display = Object.fromEntries(Object.keys(target).map((key) => [key, Math.round(from[key] + (target[key] - from[key]) * eased)]));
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

        fallbackCode(type, id) { return `${type.toUpperCase()}-${String(id).padStart(4, '0')}`; },

        // Escaping sama dengan popup peta internal (standar keamanan yang sudah ada).
        popupHtml(asset) {
            const rows = [
                ['Kecamatan', (typeof asset.desa?.kecamatan === 'string' ? asset.desa.kecamatan : asset.desa?.kecamatan?.kecamatan) || asset.desa?.kec_dtks || asset.desa?.desa || '-'],
                ['Alamat', asset.alamat || '-'],
                ['Status', asset.status || '-'],
            ];
            if (asset.type === 'rambu') rows.splice(1, 0, ['Jenis rambu', asset.jenis_rambu || '-']);
            if (asset.type === 'apil') rows.splice(1, 0, ['Jenis APIL', asset.jenis_apil || '-']);
            if (asset.type === 'lpju' && asset.jenis_lpju) rows.splice(1, 0, ['Jenis LPJU', asset.jenis_lpju]);
            const openComplaints = Number(asset.aduan_terbuka) || 0;
            if (openComplaints > 0) rows.push(['Aduan warga', `${openComplaints} sedang ditangani`]);
            const cells = rows.map(([label, value]) => `<div><dt>${this.escapeHtml(label)}</dt><dd>${this.escapeHtml(value)}</dd></div>`);
            return `<div class="asset-popup">
                <p class="asset-popup__type">${this.escapeHtml(typeLabels[asset.type] || '-')}</p>
                <p class="asset-popup__code">${this.escapeHtml(asset.kode)}</p>
                <dl>${cells.join('')}</dl>
            </div>`;
        },

        renderMarkers(fit) {
            // Tanpa DOM/Leaflet (mis. lingkungan pengujian) cukup dilewati.
            if (typeof document === 'undefined' || !window.Leaflet || !window.assetMarkerIcon) return;
            const node = document.getElementById('landing-asset-map');
            if (!node) return;

            if (!this.map) {
                const map = window.Leaflet.map(node, {
                    center: this.center,
                    zoom: 11,
                    minZoom: 9,
                    maxZoom: 18,
                    zoomControl: false,
                });
                window.Leaflet.control.zoom({ position: 'bottomright' }).addTo(map);
                // Kredit OpenStreetMap wajib tampil (lisensi peta); awalan "Leaflet" tidak wajib, jadi dihapus agar ringkas di HP.
                map.attributionControl.setPrefix(false);
                window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(map);
                assetLayer = window.assetClusterLayer().addTo(map);
                // __v_skip: Alpine tidak membungkus peta ini dengan proxy reaktif. Leaflet yang berjalan lewat proxy
                // ikut membungkus marker/cluster, lalu gagal melepas listener zoom (marker hilang/error saat zoom).
                map.__v_skip = true;
                this.map = map;
                window.setTimeout(() => this.map && this.map.invalidateSize(), 120);
            }

            assetLayer.clearLayers();
            landingMarkers.clear();
            const markers = [];

            const points = [];
            for (const type of types) {
                for (const asset of this.rows[type]) {
                    if (!this.validCoordinates(asset)) continue;
                    const item = { ...asset, type, kode: asset.qr_code || this.fallbackCode(type, asset.id) };
                    const lat = Number.parseFloat(asset.latitude);
                    const lng = Number.parseFloat(asset.longitude);
                    points.push([lat, lng]);
                    const marker = window.Leaflet.marker([lat, lng], {
                        icon: window.assetMarkerIcon(item), // komponen marker bersama
                        title: item.kode,
                        alt: `${typeLabels[type]} ${item.kode}`,
                        asset: item,
                    })
                        .bindTooltip(this.escapeHtml(item.kode), { direction: 'top', offset: [0, -56] })
                        .bindPopup(this.popupHtml(item));
                    markers.push(marker);
                    landingMarkers.set(`${type}-${asset.id}`, marker);
                }
            }
            assetLayer.addLayers(markers);

            if (fit) {
                if (points.length) {
                    // Sisakan ruang untuk panel: di kiri pada layar lebar, di bawah pada ponsel.
                    const wide = window.matchMedia && window.matchMedia('(min-width: 768px)').matches;
                    this.map.fitBounds(window.Leaflet.latLngBounds(points), {
                        paddingTopLeft: wide ? [440, 96] : [24, 88],
                        paddingBottomRight: wide ? [32, 32] : [24, 300],
                        maxZoom: 14,
                    });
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
