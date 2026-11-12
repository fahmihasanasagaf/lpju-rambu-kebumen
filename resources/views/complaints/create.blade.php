<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kirim Aduan - LPJU &amp; Rambu Kabupaten Kebumen</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?hl=id" async defer></script>
    @endif
</head>
<body class="complaint-page">
    @include('components.location-marker')
    @include('components.asset-marker')

    <header class="complaint-topbar">
        <div class="complaint-topbar__inner">
            <a href="{{ route('home') }}" class="complaint-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                <img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" class="complaint-brand__logo">
                <img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Dinas Perhubungan" class="complaint-brand__logo">
                <span class="complaint-brand__text"><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
            </a>
            <a href="{{ route('home') }}" class="complaint-topbar__link">Kembali ke beranda</a>
        </div>
    </header>

    <main class="complaint-main" x-data="complaintCreate()" x-init="init()">
        <div class="complaint-intro">
            <h1 class="complaint-title">Kirim aduan aset</h1>
            <p class="complaint-lead">Pilih lampu jalan, rambu, atau lampu lalu lintas yang bermasalah di peta, lalu ceritakan kondisinya. Tidak perlu membuat akun.</p>
        </div>

        <section x-cloak x-show="success" aria-live="polite" class="complaint-success" aria-labelledby="aduan-terkirim">
            <svg class="complaint-success__check" viewBox="0 0 52 52" aria-hidden="true">
                <circle cx="26" cy="26" r="25"/>
                <path d="M15 27.5l7.5 7.5L37.5 19"/>
            </svg>
            <h2 id="aduan-terkirim" class="complaint-success__title">Aduan berhasil diterima</h2>
            <p class="complaint-success__body">Simpan nomor aduan berikut untuk memantau perkembangan penanganannya.</p>
            <p class="complaint-success__code" x-text="successCode"></p>
            <div class="complaint-success__actions">
                <a :href="`{{ route('complaints.track') }}?kode=${successCode}`" class="complaint-button">Pantau status aduan</a>
                <button type="button" @click="resetForm()" class="complaint-button complaint-button--ghost">Kirim aduan lain</button>
                <a href="{{ route('home') }}" class="complaint-button complaint-button--ghost">Kembali ke beranda</a>
            </div>
        </section>

        <div x-show="!success" class="complaint-layout">
            <section class="complaint-map-panel" aria-labelledby="peta-aset-judul">
                <div class="complaint-map-panel__head">
                    <h2 id="peta-aset-judul" class="complaint-map-panel__title">Pilih aset di peta</h2>
                    <p class="complaint-map-panel__hint">Klik marker aset di peta untuk memilihnya.</p>
                </div>
                <div id="complaint-map" class="complaint-map" role="application" aria-label="Peta aset LPJU, rambu, dan APIL"></div>
                <div class="complaint-map-legend" aria-label="Keterangan warna marker">
                    <span><i class="auth-legend-dot auth-legend-dot--baik" aria-hidden="true"></i>Baik</span>
                    <span><i class="auth-legend-dot auth-legend-dot--perbaikan" aria-hidden="true"></i>Perbaikan</span>
                    <span><i class="auth-legend-dot auth-legend-dot--rusak" aria-hidden="true"></i>Rusak</span>
                    <span><i class="legend-complaint-badge" aria-hidden="true"></i>Aduan baru, belum dikonfirmasi</span>
                </div>
            </section>

            <form x-on:submit.prevent="submit()" class="complaint-form" novalidate>
                <div x-cloak x-show="error" role="alert" class="complaint-alert" x-text="error"></div>

                <fieldset class="complaint-fieldset">
                    <legend class="complaint-fieldset__legend"><span class="complaint-step" aria-hidden="true">1</span>Aset yang dilaporkan</legend>

                    <div class="complaint-segment" role="radiogroup" aria-label="Jenis aset">
                        <label class="complaint-segment__option">
                            <input type="radio" name="jenis_aset" value="lpju" x-model="form.jenis_aset" @change="changeType()">
                            <span>LPJU</span>
                        </label>
                        <label class="complaint-segment__option">
                            <input type="radio" name="jenis_aset" value="rambu" x-model="form.jenis_aset" @change="changeType()">
                            <span>Rambu</span>
                        </label>
                        <label class="complaint-segment__option">
                            <input type="radio" name="jenis_aset" value="apil" x-model="form.jenis_aset" @change="changeType()">
                            <span>APIL</span>
                        </label>
                    </div>

                    <div>
                        <label for="aset_id" class="field-label">Kode aset</label>
                        <select id="aset_id" x-model="form.aset_id" x-on:change="selectAsset()" class="field-input" required>
                            <option value="">Pilih aset atau klik marker di peta</option>
                            <template x-for="asset in currentAssets" :key="asset.id">
                                <option :value="String(asset.id)" x-text="optionLabel(asset)"></option>
                            </template>
                        </select>
                        <p x-show="loadingAssets" class="complaint-help">Memuat aset...</p>
                        <p x-cloak x-show="!loadingAssets && !assetError && !currentAssets.length" class="complaint-help">Belum ada aset jenis ini.</p>
                        <p x-cloak x-show="assetError" class="field-error" x-text="assetError"></p>
                        <p x-cloak x-show="fieldErrors.aset_id" class="field-error" x-text="fieldErrors.aset_id"></p>
                    </div>

                    <div x-cloak x-show="selected" class="complaint-selected" aria-live="polite">
                        <div class="complaint-selected__head">
                            <p class="complaint-selected__code" x-text="selected ? assetCode(selected) : ''"></p>
                            <span class="complaint-status" :class="selected ? `complaint-status--${selected.status}` : ''" x-text="selected ? statusLabel(selected.status) : ''"></span>
                        </div>
                        <p class="complaint-selected__address" x-text="selected?.alamat || 'Alamat belum tercatat'"></p>
                        <p x-show="selected?.jenis_rambu" class="complaint-selected__meta" x-text="selected?.jenis_rambu"></p>
                        <p x-show="Number(selected?.aduan_terbuka) > 0" class="complaint-selected__notice" x-text="`Aset ini sudah dilaporkan ${Number(selected?.aduan_terbuka)} kali dan sedang ditangani. Anda tetap bisa menambahkan aduan bila ada informasi baru.`"></p>
                    </div>
                </fieldset>

                <fieldset class="complaint-fieldset">
                    <legend class="complaint-fieldset__legend"><span class="complaint-step" aria-hidden="true">2</span>Detail masalah</legend>

                    <div>
                        <p id="kategori-label" class="field-label">Jenis masalah</p>
                        <div class="complaint-chips" role="radiogroup" aria-labelledby="kategori-label">
                            <template x-for="category in currentCategories" :key="category.value">
                                <label class="complaint-chip">
                                    <input type="radio" name="kategori_aduan" :value="category.value" x-model="form.kategori_aduan">
                                    <span x-text="category.label"></span>
                                </label>
                            </template>
                        </div>
                        <p x-cloak x-show="fieldErrors.kategori_aduan" class="field-error" x-text="fieldErrors.kategori_aduan"></p>
                    </div>

                    <div>
                        <label for="alamat_kejadian" class="field-label">Alamat atau patokan lokasi</label>
                        <input id="alamat_kejadian" x-model="form.alamat_kejadian" class="field-input" required>
                        <p class="complaint-help">Terisi otomatis dari aset yang dipilih. Tambahkan patokan bila perlu.</p>
                        <p x-cloak x-show="fieldErrors.alamat_kejadian" class="field-error" x-text="fieldErrors.alamat_kejadian"></p>
                    </div>

                    <div>
                        <label for="deskripsi" class="field-label">Keterangan</label>
                        <textarea id="deskripsi" x-model="form.deskripsi" rows="4" class="complaint-textarea" required placeholder="Contoh: lampu mati sejak tiga hari lalu, tiang miring ke arah jalan."></textarea>
                        <p x-cloak x-show="fieldErrors.deskripsi" class="field-error" x-text="fieldErrors.deskripsi"></p>
                    </div>

                    <div>
                        <label for="foto" class="field-label">Foto pendukung <span class="complaint-optional">(opsional, maksimal 2 MB)</span></label>
                        <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" @change="form.foto = $event.target.files[0] || null" class="complaint-file">
                        <p x-cloak x-show="fieldErrors.foto" class="field-error" x-text="fieldErrors.foto"></p>
                    </div>
                </fieldset>

                <fieldset class="complaint-fieldset">
                    <legend class="complaint-fieldset__legend"><span class="complaint-step" aria-hidden="true">3</span>Data pelapor</legend>

                    <div class="complaint-row">
                        <div>
                            <label for="nama_pelapor" class="field-label">Nama</label>
                            <input id="nama_pelapor" x-model="form.nama_pelapor" class="field-input" autocomplete="name" required>
                            <p x-cloak x-show="fieldErrors.nama_pelapor" class="field-error" x-text="fieldErrors.nama_pelapor"></p>
                        </div>
                        <div>
                            <label for="kontak_pelapor" class="field-label">Nomor kontak <span class="complaint-optional">(opsional)</span></label>
                            <input id="kontak_pelapor" x-model="form.kontak_pelapor" class="field-input" type="tel" autocomplete="tel">
                            <p x-cloak x-show="fieldErrors.kontak_pelapor" class="field-error" x-text="fieldErrors.kontak_pelapor"></p>
                        </div>
                    </div>
                </fieldset>

                {{-- Captcha mencegah aduan palsu yang dikirim massal oleh bot. --}}
                <div class="complaint-captcha">
                    @if (config('services.recaptcha.site_key'))
                        <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
                    @else
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">reCAPTCHA belum dikonfigurasi.</p>
                    @endif
                    <p x-cloak x-show="fieldErrors.captcha_token" class="field-error" x-text="fieldErrors.captcha_token"></p>
                </div>

                <button type="submit" :disabled="saving" class="complaint-button complaint-button--block">
                    <span x-text="saving ? 'Mengirim aduan...' : 'Kirim aduan'">Kirim aduan</span>
                </button>
            </form>
        </div>
    </main>

<script>
window.appApiBase = window.appApiBase || @json(url('/api'));
const complaintApiBase = window.appApiBase;
const escapeHtml = (value) => String(value ?? '-').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));

function complaintCreate() {
    // Disimpan di luar state Alpine: proxy reaktif memperlambat ribuan operasi internal cluster.
    let assetLayer = null;

    return {
        assets: [],
        selected: null,
        requestedType: null,
        requestedId: null,
        map: null,
        marker: null,
        saving: false,
        success: false,
        successCode: '',
        error: '',
        fieldErrors: {},
        loadingAssets: false,
        assetError: '',
        categories: [
            { value: 'lampu_mati', label: 'Lampu mati', types: ['lpju', 'apil'] },
            { value: 'kerusakan_fisik', label: 'Kerusakan fisik', types: ['lpju', 'rambu', 'apil'] },
            { value: 'rambu_tidak_jelas', label: 'Rambu tidak jelas', types: ['rambu'] },
            { value: 'lainnya', label: 'Lainnya', types: ['lpju', 'rambu', 'apil'] },
        ],
        form: {
            jenis_aset: 'lpju',
            aset_id: '',
            kategori_aduan: '',
            nama_pelapor: '',
            kontak_pelapor: '',
            alamat_kejadian: '',
            latitude: '',
            longitude: '',
            deskripsi: '',
            foto: null,
        },

        get currentAssets() {
            return this.assets.filter((asset) => asset.type === this.form.jenis_aset);
        },

        get currentCategories() {
            return this.categories.filter((category) => category.types.includes(this.form.jenis_aset));
        },

        async init() {
            const params = new URLSearchParams(window.location.search);
            this.requestedType = params.get('asset_type');
            this.requestedId = params.get('asset_id');
            const map = window.Leaflet.map('complaint-map', { center: [-7.6786, 109.6565], zoom: 11, scrollWheelZoom: false });
            window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            assetLayer = window.assetClusterLayer().addTo(map);
            // __v_skip: Alpine tidak membungkus peta ini dengan proxy reaktif. Leaflet yang berjalan lewat proxy
            // ikut membungkus marker/cluster, lalu gagal melepas listener zoom (marker hilang/error saat zoom).
            map.__v_skip = true;
            this.map = map;
            await this.loadAssets();
            setTimeout(() => this.map.invalidateSize(), 100);
        },

        async loadAssets() {
            this.loadingAssets = true;
            this.assetError = '';
            try {
                // Satu endpoint memuat semua aset (marker + daftar pilihan); tidak lagi terpotong di 500 per jenis.
                const mapAssets = this.normalize(await window.axios.get(`${complaintApiBase}/assets/map`));
                this.assets = mapAssets.map((asset) => ({ ...asset, type: asset.jenis }));
                this.renderAssetMarkers(mapAssets);

                if (this.requestedType && ['lpju', 'rambu', 'apil'].includes(this.requestedType)) {
                    this.form.jenis_aset = this.requestedType;
                    this.form.aset_id = this.requestedId || '';
                    let selected = this.findAsset(this.requestedType, this.form.aset_id);
                    if (!selected && this.requestedId) {
                        const response = await window.axios.get(`${complaintApiBase}/public/assets/${this.requestedType}/${this.requestedId}`);
                        selected = { ...response.data, type: this.requestedType };
                        this.assets.push(selected);
                    }
                    if (selected) {
                        this.selectAsset();
                    } else {
                        this.assetError = 'Aset tidak ditemukan.';
                    }
                }
            } catch (e) {
                this.assetError = e.response?.status === 404 ? 'Aset QR tidak ditemukan.' : 'Daftar aset gagal dimuat. Silakan coba lagi.';
            } finally {
                this.loadingAssets = false;
            }
        },

        normalize(response) {
            let value = response?.data ?? response;
            while (value && !Array.isArray(value) && value.data !== undefined) {
                value = value.data;
            }
            return Array.isArray(value) ? value : [];
        },

        renderAssetMarkers(assets) {
            const markers = [];
            for (const asset of assets) {
                const type = asset.jenis || asset.type;
                const lat = Number(asset.latitude);
                const lng = Number(asset.longitude);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) continue;
                const item = { ...asset, type, kode: asset.qr_code || this.code({ ...asset, type }) };
                const marker = window.Leaflet.marker([lat, lng], { icon: window.assetMarkerIcon(item), title: item.kode, asset: item })
                    .bindPopup(`<strong>${escapeHtml(item.kode)}</strong><br>${escapeHtml({ lpju: 'LPJU', rambu: 'Rambu', apil: 'APIL' }[type] || '-')}<br>${escapeHtml(item.alamat || '-')}<br>Status: ${escapeHtml(item.status || '-')}${Number(item.aduan_terbuka) > 0 ? `<br>Aduan warga: ${Number(item.aduan_terbuka)} sedang ditangani` : ''}`)
                    .on('click', () => this.pickAsset(item));
                markers.push(marker);
            }
            assetLayer?.addLayers(markers);
        },

        code(asset) {
            return `${String(asset.type).toUpperCase()}-${String(asset.id).padStart(4, '0')}`;
        },

        assetCode(asset) {
            return asset.qr_code || this.code(asset);
        },

        optionLabel(asset) {
            return asset.alamat ? `${this.assetCode(asset)} - ${asset.alamat}` : this.assetCode(asset);
        },

        statusLabel(status) {
            return { baik: 'Baik', perbaikan: 'Perbaikan', rusak: 'Rusak' }[status] || 'Status belum tercatat';
        },

        findAsset(type, id) {
            return this.assets.find((asset) => asset.type === type && String(asset.id) === String(id)) || null;
        },

        changeType() {
            this.form.aset_id = '';
            this.selected = null;
            this.assetError = '';
            if (!this.currentCategories.some((category) => category.value === this.form.kategori_aduan)) {
                this.form.kategori_aduan = '';
            }
        },

        // Klik marker memilih aset tersebut di form; aset di luar daftar 500 teratas ditambahkan dulu.
        async pickAsset(asset) {
            if (!this.findAsset(asset.type, asset.id)) {
                this.assets.push(asset);
            }
            if (this.form.jenis_aset !== asset.type) {
                this.form.jenis_aset = asset.type;
                this.changeType();
                // Tunggu opsi <select> untuk jenis baru dirender sebelum memilih nilainya.
                await this.$nextTick();
            }
            this.form.aset_id = String(asset.id);
            this.selectAsset({ zoom: false });
        },

        selectAsset({ zoom = true } = {}) {
            this.selected = this.findAsset(this.form.jenis_aset, this.form.aset_id);
            if (!this.selected) return;
            delete this.fieldErrors.aset_id;
            this.form.alamat_kejadian = this.selected.alamat || '';
            this.form.latitude = this.selected.latitude || '';
            this.form.longitude = this.selected.longitude || '';
            const lat = Number(this.form.latitude);
            const lng = Number(this.form.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                this.assetError = 'Lokasi aset belum tersedia.';
                return;
            }
            this.assetError = '';
            if (this.marker) {
                this.marker.setLatLng([lat, lng]);
            } else {
                const marker = window.Leaflet.marker([lat, lng], { icon: window.locationMarkerIcon(), title: 'Lokasi terpilih' }).addTo(this.map);
                marker.__v_skip = true;
                this.marker = marker;
                this.marker.bindTooltip('Lokasi terpilih', { direction: 'top' });
            }
            if (zoom) {
                this.map.setView([lat, lng], 16);
            } else {
                this.map.panTo([lat, lng]);
            }
        },

        async submit() {
            this.saving = true;
            this.error = '';
            this.fieldErrors = {};
            const payload = new FormData();
            Object.entries(this.form).forEach(([key, value]) => {
                if (value !== null && value !== '') payload.append(key, value);
            });
            const captchaToken = window.grecaptcha ? String(window.grecaptcha.getResponse()) : '';
            if (!captchaToken) {
                this.fieldErrors = { captcha_token: 'Centang verifikasi captcha terlebih dahulu.' };
                this.error = 'Lengkapi verifikasi captcha sebelum mengirim aduan.';
                this.saving = false;
                return;
            }
            payload.append('captcha_token', captchaToken);
            try {
                const response = await window.axios.post(`${complaintApiBase}/aduan`, payload);
                this.successCode = `ADUAN-${String(response.data.id).padStart(6, '0')}`;
                this.success = true;
                window.scrollTo({ top: 0 });
            } catch (e) {
                this.fieldErrors = e.response?.data?.errors
                    ? Object.fromEntries(Object.entries(e.response.data.errors).map(([key, messages]) => [key, messages[0]]))
                    : {};
                this.error = e.response?.status === 429
                    ? 'Terlalu banyak aduan dari jaringan Anda. Tunggu sebentar lalu coba lagi.'
                    : e.response?.data?.message || 'Aduan gagal dikirim.';
                // Token captcha hanya berlaku sekali: setelah gagal, warga perlu mencentang ulang.
                if (window.grecaptcha) window.grecaptcha.reset();
            } finally {
                this.saving = false;
            }
        },

        resetForm() {
            location.reload();
        },
    };
}
</script>
</body>
</html>
