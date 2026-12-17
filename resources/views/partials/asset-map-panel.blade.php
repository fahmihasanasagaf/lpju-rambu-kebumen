<div x-data="assetMap()" x-init="init()" class="space-y-4" x-cloak>
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        @if (empty($hideAssetMapHeader))
            <div>
                <p class="text-sm text-slate-600">Sebaran aset LPJU, Rambu, dan APIL lintas kecamatan</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">Peta aset Kebumen</h2>
            </div>
        @endif
        <div @class(['flex items-center gap-2 text-xs text-slate-500', 'sm:ml-auto' => ! empty($hideAssetMapHeader)])>
            <span>Warna marker = status</span>
            <span class="text-slate-300">|</span>
            <span>Bentuk = jenis aset</span>
            <span class="text-slate-300">|</span>
            <span x-text="`${filtered.length} aset ditampilkan`">0 aset ditampilkan</span>
        </div>
    </div>

    @include('partials.asset-map-filters')

    <section class="relative overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="relative h-[min(70vh,760px)] min-h-[520px]" x-show="!error">
            <div id="asset-map" class="absolute inset-0 z-0"></div>
            <div class="pointer-events-none absolute bottom-4 left-4 z-[500] rounded-xl border border-border bg-white/95 p-3 shadow-md">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Legenda</p>
                <div class="space-y-1.5 text-xs text-slate-700">
                    <p class="flex items-center gap-2"><span class="inline-block h-3.5 w-3.5 rounded bg-teal-500"></span> Status baik</p>
                    <p class="flex items-center gap-2"><span class="inline-block h-3.5 w-3.5 rounded bg-amber-500"></span> Dalam perbaikan</p>
                    <p class="flex items-center gap-2"><span class="inline-block h-3.5 w-3.5 rounded bg-red-500"></span> Status rusak</p>
                    <p class="flex items-center gap-2"><i class="legend-complaint-badge" aria-hidden="true"></i> Aduan baru, belum dikonfirmasi</p>
                    <p class="border-t border-border pt-1.5 text-slate-500">Bentuk marker membedakan LPJU (tiang lampu; ada panel di atasnya bila tenaga surya), Rambu (papan), dan APIL (lampu lalu lintas; satu lampu kuning untuk warning light).</p>
                </div>
            </div>
        </div>

        <div x-cloak x-show="loading === true" class="absolute inset-0 z-[600] flex flex-col items-center justify-center gap-3 bg-white/85" :aria-hidden="loading !== true">
            <span class="h-8 w-8 animate-spin rounded-full border-[3px] border-teal-200 border-t-teal-600" aria-hidden="true"></span>
            <p class="text-sm font-medium text-slate-600">Memuat data aset...</p>
        </div>

        <div x-cloak x-show="error" role="alert" class="flex flex-col items-center justify-center gap-3 px-6 py-20 text-center">
            <svg class="h-10 w-10 text-red-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
            <p class="text-sm font-medium text-slate-700" x-text="error">Gagal memuat data.</p>
            <button type="button" @click="loadData()" class="min-h-10 rounded-lg bg-navy-900 px-4 text-sm font-semibold text-white hover:bg-navy-800">Coba lagi</button>
        </div>

        <div x-cloak x-show="!loading && !error && filtered.length === 0" class="flex flex-col items-center justify-center gap-2 px-6 py-20 text-center">
            <svg class="h-10 w-10 text-slate-400" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-5.2-5.2M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" /></svg>
            <p class="text-sm font-medium text-slate-700">Tidak ada aset yang cocok dengan filter.</p>
            <p class="text-xs text-slate-500">Coba ubah filter atau tambahkan data aset melalui panel operasional.</p>
        </div>
    </section>

    <p class="text-xs text-slate-500">Peta 2D dengan marker aset bergaya isometrik.</p>
</div>
<script>
    function assetMap() {
        // Disimpan di luar state Alpine: proxy reaktif memperlambat ribuan operasi internal cluster.
        let assetLayer = null;

        return {
            map: null, loading: true, error: '',
            kebumenCenter: [-7.6786, 109.6565],
            assets: [], kecamatanList: [],
            search: '',
            filters: { type: '', kecamatan: '', status: '', year: '', complaints: false },

            get yearList() {
                return [...new Set(this.assets.map(a => a.tahun_anggaran).filter(Boolean))].sort((a, b) => b - a);
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.assets.filter(a => {
                    if (this.filters.type && a.type !== this.filters.type) return false;
                    if (this.filters.kecamatan && String(a.desa?.kd_kec ?? '') !== this.filters.kecamatan) return false;
                    if (this.filters.status && (a.status || '') !== this.filters.status) return false;
                    if (this.filters.year && String(a.tahun_anggaran ?? '') !== this.filters.year) return false;
                    if (this.filters.complaints && !(Number(a.aduan_terbuka) > 0)) return false;
                    if (q && !(a.kode.toLowerCase().includes(q) || (a.alamat || '').toLowerCase().includes(q))) return false;
                    return true;
                });
            },

            async init() {
                try {
                    this.initMap();
                    await this.loadData();
                } catch (e) {
                    this.error = this.describeError(e);
                    console.error('[asset-map] initialization failed', e);
                } finally {
                    this.loading = false;
                }
                this.$watch('filtered', () => this.renderMarkers());
            },

            initMap() {
                const container = document.getElementById('asset-map');
                if (!container) throw new Error('Container peta #asset-map tidak ditemukan.');
                if (this.map) this.map.remove();
                const map = window.Leaflet.map(container, {
                    center: this.kebumenCenter,
                    zoom: 11,
                    minZoom: 9,
                    maxZoom: 18,
                    scrollWheelZoom: false,
                });
                const tiles = window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(map);
                tiles.on('tileerror', () => {
                    this.error = 'Tile peta gagal dimuat. Periksa koneksi internet atau akses OpenStreetMap.';
                });
                assetLayer = window.assetClusterLayer().addTo(map);
                // __v_skip: Alpine tidak membungkus peta ini dengan proxy reaktif. Leaflet yang berjalan lewat proxy
                // ikut membungkus marker/cluster, lalu gagal melepas listener zoom (marker hilang/error saat zoom).
                map.__v_skip = true;
                this.map = map;
                this.fitToKebumen();
                // Peta bisa sudah diganti sebelum waktunya tiba; peta yang dibuang tidak boleh diukur lagi.
                setTimeout(() => this.map === map && map.invalidateSize(), 100);
            },

            // Peta dibuat saat panel masih x-cloak (ukuran 0x0). Leaflet harus
            // mengukur ulang kontainer dulu, kalau tidak fitBounds melompat ke maxZoom.
            whenMapSized(callback) {
                if (!this.map) return;
                const container = this.map.getContainer();
                const ready = () => container.clientWidth > 0 && container.clientHeight > 0;
                if (ready()) {
                    this.map.invalidateSize();
                    callback();
                    return;
                }
                const observer = new ResizeObserver(() => {
                    if (!ready()) return;
                    observer.disconnect();
                    this.map.invalidateSize();
                    callback();
                });
                observer.observe(container);
            },

            fitToKebumen() {
                this.whenMapSized(() => this.map.setView(this.kebumenCenter, 11));
            },

            validCoordinates(asset) {
                const lat = Number.parseFloat(asset.latitude);
                const lng = Number.parseFloat(asset.longitude);
                return Number.isFinite(lat) && Number.isFinite(lng)
                    && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
            },

            fitToAssetsOrKebumen() {
                this.whenMapSized(() => {
                    const points = this.filtered.filter((asset) => this.validCoordinates(asset));
                    if (points.length === 0) {
                        this.map.setView(this.kebumenCenter, 11);
                        return;
                    }
                    const bounds = window.Leaflet.latLngBounds(points.map((asset) => [Number.parseFloat(asset.latitude), Number.parseFloat(asset.longitude)]));
                    this.map.fitBounds(bounds, { padding: [32, 32], maxZoom: 14 });
                });
            },

            async loadData() {
                this.loading = true; this.error = '';
                try {
                    const endpoints = ['/peta/data', '/referensi/kecamatan'];
                    const [assetsRes, kecamatanRes] = await Promise.all(
                        endpoints.map((endpoint) => window.axios.get(endpoint, { headers: { Accept: 'application/json' } }))
                    );
                    let body = assetsRes.data;
                    while (body && body.data && !Array.isArray(body.data)) body = body.data;
                    const assets = Array.isArray(body?.data) ? body.data : [];
                    // Jenis aset tambahan (Master data) hanya untuk petugas: dimuat terpisah dari data peta publik.
                    const lain = await window.axios.get('/peta/lain').then((response) => response.data?.data || []).catch(() => []);
                    this.assets = [...assets, ...lain].map((item) => ({ ...item, type: item.jenis, kode: item.kode || item.qr_code || `${item.jenis.toUpperCase()}-${String(item.id).padStart(4, '0')}` }));
                    this.kecamatanList = kecamatanRes.data || [];
                    this.renderMarkers();
                    this.fitToAssetsOrKebumen();
                } catch (e) {
                    this.error = this.describeError(e);
                    console.error('[asset-map] data request failed', e);
                } finally {
                    this.loading = false;
                }
            },

            describeError(error) {
                const response = error?.response;
                const body = response?.data;
                if (body?.message) return `Gagal memuat data (${response.status}): ${body.message}`;
                if (response) return `Gagal memuat data (${response.status} ${response.statusText || 'HTTP error'}).`;
                if (error?.request) return 'Gagal memuat data: server tidak merespons.';
                return `Gagal memuat data: ${error?.message || 'kesalahan tidak diketahui.'}`;
            },

            markerIcon(asset) {
                return window.assetMarkerIcon(asset);
            },

            escapeHtml(value) {
                return String(value ?? '-').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
                }[character]));
            },

            photoUrl(value) {
                const path = String(value ?? '').replace(/^\/+/, '').replace(/^storage\//, '');
                if (!path || path.startsWith('http:') || path.startsWith('https:')
                    || path.includes('..')
                    || !/^foto\/[a-zA-Z0-9_./-]+\.(?:jpe?g|png|webp)$/i.test(path)) return null;
                return `/storage/${path}`;
            },

            // complaints: undefined = belum dimuat, array = daftar aduan terbuka aset ini.
            popupHtml(asset, complaints = undefined, complaintError = '') {
                const kec = asset.desa?.kecamatan?.kecamatan || asset.desa?.kec_dtks || '-';
                const rows = [
                    ['Kecamatan', kec],
                    ['Alamat', asset.alamat || '-'],
                    ['Status', asset.status || '-'],
                    ['Tahun anggaran', asset.tahun_anggaran ?? '-'],
                ];
                if (asset.type === 'rambu') rows.splice(1, 0, ['Jenis rambu', asset.jenis_rambu || '-']);
                if (asset.type === 'apil') rows.splice(1, 0, ['Jenis APIL', asset.jenis_apil || '-']);
                if (asset.type === 'lpju' && asset.jenis_lpju) rows.splice(1, 0, ['Jenis LPJU', asset.jenis_lpju]);
                const photoUrl = this.photoUrl(asset.foto);
                const cells = rows.map(([label, value]) => `<div><dt>${this.escapeHtml(label)}</dt><dd>${this.escapeHtml(value)}</dd></div>`);
                if (photoUrl) {
                    cells.push(`<div><dt>Foto</dt><dd><a href="${photoUrl}" target="_blank" rel="noreferrer">Lihat foto</a></dd></div>`);
                }
                const openCount = Number(asset.aduan_terbuka) || 0;
                let complaintSection = '';
                if (openCount > 0) {
                    let body = '<p class="asset-popup__muted">Memuat aduan...</p>';
                    if (complaintError) {
                        body = `<p class="asset-popup__muted">${this.escapeHtml(complaintError)}</p>`;
                    } else if (Array.isArray(complaints)) {
                        body = complaints.length
                            ? `<ul class="asset-popup__complaints">${complaints.map((item) => {
                                const id = Number(item.id);
                                return `<li><a href="/complaints/${id}">ADUAN-${String(id).padStart(6, '0')}</a><span>${this.escapeHtml(item.kategori_aduan)} &middot; ${this.escapeHtml(item.status_aduan)} &middot; ${this.escapeHtml(item.tanggal_aduan)}</span></li>`;
                            }).join('')}</ul>`
                            : '<p class="asset-popup__muted">Tidak ada aduan terbuka.</p>';
                    }
                    complaintSection = `<div class="asset-popup__section"><p class="asset-popup__section-title">Aduan warga belum selesai (${openCount})</p>${body}</div>`;
                }
                return `<div class="asset-popup">
                    <p class="asset-popup__type">${this.escapeHtml({ lpju: 'LPJU', rambu: 'Rambu', apil: 'APIL' }[asset.type] || asset.jenis_aset || '-')}</p>
                    <p class="asset-popup__code">${this.escapeHtml(asset.kode)}</p>
                    <dl>${cells.join('')}</dl>
                    ${complaintSection}
                </div>`;
            },

            renderMarkers() {
                if (!this.map) return;
                assetLayer.clearLayers();
                const markers = [];
                for (const asset of this.filtered) {
                    const lat = parseFloat(asset.latitude), lng = parseFloat(asset.longitude);
                    if (!this.validCoordinates(asset)) continue;
                    const marker = window.Leaflet.marker([lat, lng], { icon: this.markerIcon(asset), title: asset.kode, asset });
                    marker.bindTooltip(this.escapeHtml(asset.kode), { direction: 'top', offset: [0, -50] });
                    marker.bindPopup(this.popupHtml(asset));
                    if (Number(asset.aduan_terbuka) > 0) {
                        marker.on('popupopen', () => this.loadComplaints(asset, marker));
                    }
                    markers.push(marker);
                }
                assetLayer.addLayers(markers);
            },

            async loadComplaints(asset, marker) {
                try {
                    const response = await window.axios.get('/complaints/data', { params: { jenis_aset: asset.type, aset_id: asset.id, terbuka: 1 } });
                    marker.setPopupContent(this.popupHtml(asset, response.data?.data || []));
                } catch (e) {
                    marker.setPopupContent(this.popupHtml(asset, undefined, 'Daftar aduan gagal dimuat.'));
                }
            },

            resetFilters() {
                this.search = '';
                this.filters = { type: '', kecamatan: '', status: '', year: '', complaints: false };
                this.fitToKebumen();
            },
        };
    }
</script>
