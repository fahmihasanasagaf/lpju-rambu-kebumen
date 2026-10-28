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
                    <span class="auth-brand__logos">
                        <span class="auth-brand__mark auth-brand__mark--nav"><img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" onerror="this.remove(); this.parentElement.textContent='KB';"></span>
                        <span class="auth-brand__mark auth-brand__mark--nav"><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" onerror="this.parentElement.remove();"></span>
                    </span>
                    <span><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
                </a>
                <nav class="landing-nav__links" aria-label="Tautan utama">
                    <a href="{{ route('complaints.track') }}">Cek aduan</a>
                    <a href="{{ route('complaints.create') }}" class="landing-nav__aduan">Kirim aduan</a>
                </nav>
            </div>
        </header>

        {{-- Hero terbagi: panel konten di kiri, peta aset nyata di kanan (marker = komponen bersama). --}}
        <section id="peta" class="landing-hero" aria-label="Peta sebaran aset Kabupaten Kebumen">
            <div class="landing-hero__map-wrap">
                <div id="landing-asset-map" class="landing-hero__map landing-map" role="region" aria-label="Peta lokasi aset LPJU dan rambu"></div>
                <div class="landing-legend" data-landing-reveal="legend">
                    <span><i class="auth-legend-dot auth-legend-dot--baik" aria-hidden="true"></i>Baik</span>
                    <span><i class="auth-legend-dot auth-legend-dot--perbaikan" aria-hidden="true"></i>Perbaikan</span>
                    <span><i class="auth-legend-dot auth-legend-dot--rusak" aria-hidden="true"></i>Rusak</span>
                    <span><i class="legend-complaint-badge" aria-hidden="true">2</i>Aduan baru</span>
                </div>
            </div>

            <div class="landing-hero__panel">
                <div class="landing-hero__content" data-landing-reveal="content">
                    <p class="landing-kicker">Layanan publik Kabupaten Kebumen</p>
                    <h1 class="landing-title">Lihat kondisi LPJU dan rambu, laporkan kalau ada masalah</h1>
                    <p class="landing-lead">
                        Lokasi dan status Lampu Penerangan Jalan Umum (LPJU) serta rambu Kebumen dalam satu peta.
                        Ada yang padam atau rusak? Laporkan langsung dari sini.
                    </p>
                </div>

                {{-- Pencarian ala FixMyStreet: cari kode aset atau nama jalan, peta langsung menuju asetnya. --}}
                <div class="landing-search" data-landing-reveal="search" @click.outside="query = ''">
                    <label for="landing-search-input" class="landing-search__label">Cari aset di peta</label>
                    <div class="landing-search__field">
                        <svg class="landing-search__icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-5.2-5.2M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" /></svg>
                        <input id="landing-search-input" type="search" x-model="query" @keydown.enter.prevent="searchResults.length && focusResult(searchResults[0])" @keydown.escape="query = ''" class="landing-search__input" placeholder="Kode aset atau nama jalan, mis. LPJU-0001" autocomplete="off" aria-controls="landing-search-results" :aria-expanded="query.trim().length >= 2">
                    </div>
                    <ul id="landing-search-results" x-cloak x-show="query.trim().length >= 2" class="landing-search__results" role="listbox" aria-label="Hasil pencarian aset">
                        <template x-for="result in searchResults" :key="result.key">
                            <li role="option">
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

                <div class="landing-actions" data-landing-reveal="actions">
                    <a href="{{ route('complaints.create') }}" class="landing-button">Kirim aduan</a>
                    <a href="#cara-melapor" class="landing-button landing-button--ghost">Cara melapor</a>
                </div>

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
                                <span class="landing-stat__value" x-text="display.lpju">0</span>
                                <span class="landing-stat__label">LPJU</span>
                            </div>
                            <div class="landing-stat">
                                <span class="landing-stat__value" x-text="display.rambu">0</span>
                                <span class="landing-stat__label">Rambu</span>
                            </div>
                            <div class="landing-stat">
                                <span class="landing-stat__value" x-text="loading ? 0 : statusCounts.rusak">0</span>
                                <span class="landing-stat__label">Rusak</span>
                            </div>
                        </div>

                        <p x-cloak x-show="!loading && !error && truncated" class="landing-summary__note">
                            Peta menampilkan <span x-text="markerRows">0</span> baris pertama per jenis; total <span x-text="total">0</span>.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Kondisi aset dihitung dari baris marker yang sudah dimuat untuk peta. --}}
        <section class="landing-section landing-status" aria-labelledby="kondisi-aset">
            <div class="landing-container landing-status__grid landing-reveal">
                <div>
                    <h2 id="kondisi-aset" class="landing-heading">Kondisi aset di lapangan</h2>
                    <p class="landing-section__lead" x-text="statusLabel" aria-live="polite">Memuat...</p>
                </div>
                <dl class="landing-status__list">
                    <div class="landing-status__item landing-status__item--baik">
                        <dt>Baik</dt>
                        <dd x-text="loading ? '-' : statusCounts.baik">-</dd>
                    </div>
                    <div class="landing-status__item landing-status__item--perbaikan">
                        <dt>Perbaikan</dt>
                        <dd x-text="loading ? '-' : statusCounts.perbaikan">-</dd>
                    </div>
                    <div class="landing-status__item landing-status__item--rusak">
                        <dt>Rusak</dt>
                        <dd x-text="loading ? '-' : statusCounts.rusak">-</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section id="cara-melapor" class="landing-section landing-steps" aria-labelledby="cara-melapor-judul">
            <div class="landing-container landing-reveal">
                <h2 id="cara-melapor-judul" class="landing-heading">Melapor cukup tiga langkah</h2>
                <p class="landing-section__lead">Tanpa membuat akun. Aduan langsung masuk ke petugas Dinas Perhubungan.</p>
                <ol class="landing-steps__list">
                    <li class="landing-step">
                        <span class="landing-step__number" aria-hidden="true">1</span>
                        <h3 class="landing-step__title">Temukan asetnya</h3>
                        <p class="landing-step__body">Pindai kode QR yang tertempel di tiang lampu atau rambu, atau pilih asetnya dari peta.</p>
                    </li>
                    <li class="landing-step">
                        <span class="landing-step__number" aria-hidden="true">2</span>
                        <h3 class="landing-step__title">Isi formulir aduan</h3>
                        <p class="landing-step__body">Pilih jenis masalah, tulis keterangan singkat, dan lampirkan foto bila ada.</p>
                    </li>
                    <li class="landing-step">
                        <span class="landing-step__number" aria-hidden="true">3</span>
                        <h3 class="landing-step__title">Petugas menindaklanjuti</h3>
                        <p class="landing-step__body">Petugas mengonfirmasi aduan, memperbaiki asetnya, lalu menandainya selesai. Warna marker di peta ikut berubah.</p>
                    </li>
                </ol>
            </div>
        </section>

        <section class="landing-section landing-cta" aria-labelledby="ajakan-aduan">
            <div class="landing-container landing-cta__panel landing-reveal">
                <div>
                    <h2 id="ajakan-aduan" class="landing-heading">Melihat lampu padam atau rambu rusak?</h2>
                    <p class="landing-section__lead">Foto dan lokasi yang jelas memudahkan petugas memeriksa aduan Anda.</p>
                </div>
                <a href="{{ route('complaints.create') }}" class="landing-button">Kirim aduan</a>
            </div>
        </section>

        <footer class="landing-footer">
            <div class="landing-footer__identity">
                <img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" class="landing-footer__logo" loading="lazy">
                <img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" class="landing-footer__logo" loading="lazy">
                <div>
                    <p class="landing-footer__brand"><strong>LPJU &amp; Rambu Kabupaten Kebumen</strong></p>
                    <p class="landing-footer__meta">Sistem pemantauan aset Dinas Perhubungan <span aria-hidden="true">&bull;</span> {{ now()->year }}</p>
                </div>
            </div>
            <nav class="landing-footer__links" aria-label="Tautan footer">
                <a href="#peta">Peta aset</a>
                <a href="#cara-melapor">Cara melapor</a>
                <a href="{{ route('complaints.create') }}">Kirim aduan</a>
                <a href="{{ route('complaints.track') }}">Cek status aduan</a>
            </nav>
        </footer>
    </div>

<script>
// Refresh selalu mulai dari atas: browser tidak mengembalikan posisi scroll lama,
// dan tautan di dalam halaman menggulir tanpa menambahkan #anchor ke URL.
if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="#"]');
    const target = link && document.getElementById(link.getAttribute('href').slice(1));
    if (!target) return;
    event.preventDefault();
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
});

function publicAssetDirectory() {
    // Marker Leaflet disimpan di luar state Alpine agar tidak dibungkus proxy reaktif.
    const landingMarkers = new Map();

    return {
        query: '',
        loading: true,
        error: '',
        meta: { lpju: 0, rambu: 0 },
        display: { lpju: 0, rambu: 0 },
        rows: { lpju: [], rambu: [] },
        calls: 0,
        markerRows: 0,
        map: null,
        layers: { lpju: null, rambu: null },
        center: [-7.6786, 109.6565],
        markerPage: 500,   // batas halaman endpoint publik (tanpa perubahan API)
        countDuration: 700, // satu reveal, di bawah 1 detik

        get total() { return this.meta.lpju + this.meta.rambu; },
        get loadedRows() { return this.rows.lpju.length + this.rows.rambu.length; },
        get truncated() { return this.loadedRows < this.total; },
        get summaryLabel() { return this.loading ? 'Memuat...' : `${this.total} aset terdaftar`; },
        get searchResults() {
            const term = this.query.trim().toLowerCase();
            if (term.length < 2) return [];
            const results = [];
            for (const type of ['lpju', 'rambu']) {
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
            if (!marker || !this.map) return;
            this.map.setView(marker.getLatLng(), 17);
            marker.openPopup();
            if (window.matchMedia && window.matchMedia('(max-width: 1023px)').matches) {
                document.getElementById('landing-asset-map')?.scrollIntoView({ behavior: this.reducedMotion ? 'auto' : 'smooth', block: 'center' });
            }
        },
        get statusCounts() {
            const counts = { baik: 0, perbaikan: 0, rusak: 0 };
            for (const asset of [...this.rows.lpju, ...this.rows.rambu]) {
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
            const openComplaints = Number(asset.aduan_terbuka) || 0;
            if (openComplaints > 0) rows.push(['Aduan warga', `${openComplaints} sedang ditangani`]);
            const cells = rows.map(([label, value]) => `<div><dt>${this.escapeHtml(label)}</dt><dd>${this.escapeHtml(value)}</dd></div>`);
            return `<div class="asset-popup">
                <p class="asset-popup__type">${this.escapeHtml(asset.type === 'lpju' ? 'LPJU' : 'Rambu')}</p>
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
                window.setTimeout(() => this.map && this.map.invalidateSize(), 120);
            }

            this.layers.lpju.clearLayers();
            this.layers.rambu.clearLayers();
            landingMarkers.clear();

            const points = [];
            for (const type of ['lpju', 'rambu']) {
                for (const asset of this.rows[type]) {
                    if (!this.validCoordinates(asset)) continue;
                    const item = { ...asset, type, kode: asset.qr_code || this.fallbackCode(type, asset.id) };
                    const lat = Number.parseFloat(asset.latitude);
                    const lng = Number.parseFloat(asset.longitude);
                    points.push([lat, lng]);
                    const marker = window.Leaflet.marker([lat, lng], {
                        icon: window.assetMarkerIcon(item), // komponen marker bersama
                        title: item.kode,
                        alt: `${type === 'lpju' ? 'LPJU' : 'Rambu'} ${item.kode}`,
                    })
                        .bindTooltip(this.escapeHtml(item.kode), { direction: 'top', offset: [0, -56] })
                        .bindPopup(this.popupHtml(item))
                        .addTo(type === 'lpju' ? this.layers.lpju : this.layers.rambu);
                    landingMarkers.set(`${type}-${asset.id}`, marker);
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
