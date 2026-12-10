@include('components.location-marker')
@php($editing = $editing ?? false)
<x-referensi-desa />
<div x-data="rambuForm({{ $editing ? 'true' : 'false' }}, @js($id ?? null), @js(\App\Models\KategoriAset::namaUntuk('rambu')))" x-init="init()" x-cloak>
    <x-alert message="error" class="mb-5" />
    <x-alert type="success" message="success" class="mb-5" />
    <x-alert type="warning" message="lookupError" class="mb-5" />

    <form @submit.prevent="submit" class="space-y-6" novalidate>
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-navy-900">Informasi rambu</h3>
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-searchable-select id="desa-search" label="Desa" model="form.desa_id" options="desaOptions" placeholder="Cari desa..." required error="fieldErrors.desa_id" empty-text="Desa tidak ditemukan" />
                <x-searchable-select id="sumber_dana_search" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Boleh dikosongkan" error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" />
                <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" />
                <div>
                    <label for="jenis_rambu" class="field-label">Jenis rambu <span class="text-red-500">*</span></label>
                    <select id="jenis_rambu" x-model="form.jenis_rambu" class="field-input" required>
                        <option value="">Pilih kategori rambu</option>
                        <template x-for="category in signCategories" :key="category"><option :value="category" x-text="category"></option></template>
                        {{-- Safari tetap menampilkan <option> yang disembunyikan, jadi pilihan nilai lama hanya dibuat bila ada. --}}
                        <template x-if="form.jenis_rambu && !signCategories.includes(form.jenis_rambu)">
                            <option :value="form.jenis_rambu" selected x-text="form.jenis_rambu"></option>
                        </template>
                    </select>
                    <p x-show="legacySignCategory" class="mt-1 text-xs text-amber-700">Nilai lama dipertahankan apa adanya. Pilih kategori baru hanya jika memang ingin mengubahnya.</p>
                    <p x-show="fieldErrors.jenis_rambu" class="field-error" x-text="fieldErrors.jenis_rambu"></p>
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat" class="field-label">Alamat <span class="text-red-500">*</span></label>
                    <input id="alamat" x-model="form.alamat" type="text" maxlength="255" class="field-input" placeholder="Jl. ... (terisi otomatis setelah titik dipilih di peta)" required>
                    <p x-show="fieldErrors.alamat" class="field-error" x-text="fieldErrors.alamat"></p>
                </div>
                <x-ruas-jalan-field />
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-navy-900">Lokasi dan pemasangan</h3>
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="rounded-xl border border-border bg-slate-50 p-3 sm:col-span-2">
                    <p class="text-sm font-semibold text-navy-900">Pilih lokasi dari peta</p>
                    <p class="mt-1 text-xs text-slate-600">Klik lokasi Rambu pada peta untuk mengisi koordinat.</p>
                    <div id="rambu-location-map" class="mt-3 h-64 w-full overflow-hidden rounded-lg bg-[#dbe7e5]"></div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" @click="clearLocation" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700">Hapus titik</button>
                        <button type="button" @click="useMyLocation" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700">Gunakan lokasi saya</button>
                    </div>
                    <div class="mt-3">
                        <label for="koordinat-link" class="field-label">Atau tempel link Google Maps / koordinat</label>
                        <input id="koordinat-link" type="text" class="field-input" placeholder="https://www.google.com/maps/... atau -7.6786, 109.6565" @change="pakaiLink($event.target)" @paste="setTimeout(() => pakaiLink($event.target))">
                    </div>
                    <p x-show="locationError" class="mt-2 text-xs text-red-600" x-text="locationError"></p>
                </div>
                <div>
                    <label for="latitude" class="field-label">Latitude <span class="text-red-500">*</span></label>
                    <input id="latitude" x-model="form.latitude" type="text" inputmode="decimal" class="field-input" placeholder="-7.6786" required>
                    <p x-show="fieldErrors.latitude" class="field-error" x-text="fieldErrors.latitude"></p>
                </div>
                <div>
                    <label for="longitude" class="field-label">Longitude <span class="text-red-500">*</span></label>
                    <input id="longitude" x-model="form.longitude" type="text" inputmode="decimal" class="field-input" placeholder="109.6565" required>
                    <p x-show="fieldErrors.longitude" class="field-error" x-text="fieldErrors.longitude"></p>
                </div>
                <div>
                    <label for="tahun_anggaran" class="field-label">Tahun anggaran</label>
                    <input id="tahun_anggaran" name="tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" x-model.number="form.tahun_anggaran" class="field-input" placeholder="Contoh: 2026">
                    <p x-show="fieldErrors.tahun_anggaran" class="field-error" x-text="fieldErrors.tahun_anggaran"></p>
                </div>
                <div>
                    <label for="status" class="field-label">Status</label>
                    <select id="status" x-model="form.status" class="field-input">
                        <option value="baik">Baik</option>
                        <option value="rusak">Rusak</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </div>
                {{-- Status baru menjadi perbaikan: catat operator yang datang memperbaiki. --}}
                <div x-show="needsRepairer" class="sm:col-span-2">
                    <label for="penanggung_jawab_id" class="field-label">Petugas yang memperbaiki <span class="text-red-500">*</span></label>
                    <select id="penanggung_jawab_id" x-model="form.penanggung_jawab_id" class="field-input">
                        <option value="">Pilih operator...</option>
                        <template x-for="officer in officers" :key="officer.id"><option :value="String(officer.id)" x-text="officer.name"></option></template>
                    </select>
                    <p x-show="fieldErrors.penanggung_jawab_id" class="field-error" x-text="fieldErrors.penanggung_jawab_id"></p>
                </div>
                <div>
                    <label for="tanggal_diterima" class="field-label">Tanggal diterima</label>
                    <input id="tanggal_diterima" x-model="form.tanggal_diterima" type="date" class="field-input">
                </div>
                <div>
                    <label for="tanggal_pasang" class="field-label">Tanggal pasang</label>
                    <input id="tanggal_pasang" x-model="form.tanggal_pasang" type="date" class="field-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="foto" class="field-label">Foto aset <span class="font-normal text-slate-500">(JPG, PNG, WEBP maksimal 2 MB)</span></label>
                    <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" @change="form.foto = $event.target.files[0] || null" class="field-input file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-xs file:font-semibold">
                    <p x-show="currentPhoto" class="mt-2 break-all text-xs text-slate-500">Foto saat ini: <span x-text="currentPhoto"></span></p>
                    <p x-show="fieldErrors.foto" class="field-error" x-text="fieldErrors.foto"></p>
                </div>
                <div x-show="editing" class="sm:col-span-2">
                    <label for="keterangan_histori" class="field-label">Keterangan perubahan status</label>
                    <input id="keterangan_histori" x-model="form.keterangan_histori" type="text" maxlength="255" class="field-input" placeholder="Opsional, tersimpan pada histori jika status berubah">
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <a href="{{ route('assets.rambu.index') }}" class="action-button">Batal</a>
            <button type="submit" :disabled="saving" class="action-button-primary gap-2 disabled:cursor-not-allowed disabled:opacity-60">
                <span x-show="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                <span x-text="saving ? 'Menyimpan...' : (editing ? 'Simpan perubahan' : 'Simpan Rambu')">Simpan Rambu</span>
            </button>
        </div>
    </form>
</div>
<script>
function rambuForm(editing, id, signCategories) {
    return {
        ...window.isiAlamatDariPeta(),
        // Operator penanggung jawab perbaikan, dipilih saat status diubah menjadi perbaikan.
        officers: [], originalStatus: '',
        get kunciAset() { return editing ? `rambu-${id}` : null; },
        editing, id, signCategories: Array.isArray(signCategories) ? signCategories : [], saving: false, error: '', success: '', currentPhoto: '', locationError: '',
        map: null, locationMarker: null, lookups: { desa: [], sumberDana: [] }, lookupError: '', fieldErrors: {},
        form: { desa_id: '', sumber_dana_id: '', kewenangan: '', ruas_jalan: '', jenis_rambu: '', alamat: '', latitude: '', longitude: '', tahun_anggaran: '', tanggal_diterima: '', tanggal_pasang: '', status: 'baik', foto: null, keterangan_histori: '', penanggung_jawab_id: window.authUser?.role === 'operator' ? String(window.authUser.id) : '' },
        async init() {
            this.$watch('form.desa_id', (id) => this.focusOnDesa(this.lookups.desa.find((desa) => String(desa.id) === String(id))));
            try {
                const requests = [(window.referensiDesa?.() ?? window.axios.get('/referensi/desa')), window.axios.get('/referensi/sumber-dana').catch(() => null)];
                if (this.editing) requests.push(window.axios.get(`/assets/rambu/${this.id}/data`));
                const results = await Promise.all(requests);
                this.lookups.desa = this.normalizeList(results[0]);
                if (results[1]) {
                    this.lookups.sumberDana = this.normalizeList(results[1]);
                } else {
                    this.lookupError = 'Daftar sumber dana gagal dimuat sehingga pilihan sumber dana kosong. Muat ulang halaman untuk mencoba lagi.';
                }
                if (this.editing) this.fill(this.normalizeItem(results[2]));
                this.initLocationMap();
            } catch (e) {
                this.error = this.message(e);
            }
        },
        normalizeList(response) {
            const value = response?.data ?? response;
            return Array.isArray(value) ? value : (Array.isArray(value?.data) ? value.data : []);
        },
        normalizeItem(response) {
            const value = response?.data ?? response;
            return value?.data && !Array.isArray(value.data) ? value.data : value;
        },
        initLocationMap() {
            if (this.map || !window.Leaflet) return;
            this.map = window.Leaflet.map('rambu-location-map', { center: [-7.6786, 109.6565], zoom: 11, scrollWheelZoom: false, minZoom: 9, maxZoom: 18 });
            window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(this.map);
            this.map.on('click', (event) => {
                this.setLocation(event.latlng.lat, event.latlng.lng);
                this.isiDariPeta(event.latlng.lat, event.latlng.lng);
            });
            const lat = Number.parseFloat(this.form.latitude);
            const lng = Number.parseFloat(this.form.longitude);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                this.setLocation(lat, lng, false);
                this.map.setView([lat, lng], 14);
            }
            setTimeout(() => this.map.invalidateSize(), 100);
        },
        setLocation(lat, lng, recenter = true) {
            if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return;
            this.form.latitude = lat.toFixed(6);
            this.form.longitude = lng.toFixed(6);
            this.locationError = '';
            if (this.locationMarker) {
                this.locationMarker.setLatLng([lat, lng]);
            } else {
                this.locationMarker = window.Leaflet.marker([lat, lng], { icon: window.locationMarkerIcon(), title: 'Lokasi terpilih' }).addTo(this.map);
                this.locationMarker.bindTooltip('Lokasi terpilih', { direction: 'top', offset: [0, -42] });
            }
            if (recenter) this.map.setView([lat, lng], Math.max(this.map.getZoom(), 13));
        },
        clearLocation() {
            this.form.latitude = '';
            this.form.longitude = '';
            if (this.locationMarker) {
                this.locationMarker.remove();
                this.locationMarker = null;
            }
        },
        get desaOptions() { return this.lookups.desa.map((desa) => ({ value: desa.id, label: this.desaLabel(desa) })); },
        get sumberOptions() { return this.lookups.sumberDana.map((source) => ({ value: source.id, label: source.nama_sumber })); },
        get legacySignCategory() { return !!this.form.jenis_rambu && !this.signCategories.includes(this.form.jenis_rambu); },
        desaLabel(desa) { return `${desa.desa} — ${desa.kecamatan?.kecamatan || desa.kec_dtks || '-'}`; },
        /** Arahkan peta ke desa terpilih, kecuali titik lokasi sudah ditentukan. */
        focusOnDesa(desa) {
            if (!this.map || this.locationMarker) return;
            const currentLat = Number.parseFloat(this.form.latitude);
            const currentLng = Number.parseFloat(this.form.longitude);
            if (Number.isFinite(currentLat) && Number.isFinite(currentLng)) return;
            const lat = Number.parseFloat(desa?.latitude);
            const lng = Number.parseFloat(desa?.longitude);
            if (!Number.isFinite(lat) || lat < -90 || lat > 90 || !Number.isFinite(lng) || lng < -180 || lng > 180) return;
            this.map.setView([lat, lng], 13);
        },
        useMyLocation() {
            if (!navigator.geolocation) {
                this.locationError = 'Browser tidak mendukung lokasi.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.setLocation(position.coords.latitude, position.coords.longitude, true);
                    this.isiDariPeta(position.coords.latitude, position.coords.longitude);
                },
                () => { this.locationError = 'Izin lokasi ditolak atau lokasi tidak tersedia.'; },
            );
        },
        fill(item) {
            this.form = { ...this.form, ...item, desa_id: String(item.desa_id || ''), sumber_dana_id: String(item.sumber_dana_id || ''), kewenangan: item.kewenangan || '', ruas_jalan: item.ruas_jalan || '', foto: null };
            this.currentPhoto = item.foto || '';
            this.originalStatus = item.status || '';
            window.axios.get('/referensi/petugas').then((response) => { this.officers = response.data || []; }).catch(() => {});
        },
        /** Status aset baru diubah menjadi perbaikan pada form edit. */
        get needsRepairer() { return this.editing && this.form.status === 'perbaikan' && this.originalStatus !== 'perbaikan'; },
        /** Pemeriksaan cepat di browser; aturan lengkapnya tetap divalidasi API. */
        clientErrors() {
            const lat = Number.parseFloat(this.form.latitude);
            const lng = Number.parseFloat(this.form.longitude);
            if (!this.form.desa_id) return { desa_id: 'Desa wajib dipilih.' };
            if (!String(this.form.alamat || '').trim()) return { alamat: 'Alamat wajib diisi.' };
            // Aset hasil import boleh disimpan tanpa koordinat saat diubah; aset baru wajib punya titik.
            const tanpaTitik = this.editing && !String(this.form.latitude ?? '').trim() && !String(this.form.longitude ?? '').trim();
            if (!tanpaTitik && (!Number.isFinite(lat) || lat < -90 || lat > 90)) return { latitude: 'Latitude wajib berupa angka antara -90 dan 90.' };
            if (!tanpaTitik && (!Number.isFinite(lng) || lng < -180 || lng > 180)) return { longitude: 'Longitude wajib berupa angka antara -180 dan 180.' };
            if (this.needsRepairer && !this.form.penanggung_jawab_id) return { penanggung_jawab_id: 'Pilih petugas yang memperbaiki.' };
            return null;
        },
        async submit() {
            this.error = '';
            this.fieldErrors = this.clientErrors() || {};
            if (this.fieldErrors.desa_id || this.fieldErrors.alamat) this.error = 'Lengkapi field wajib sebelum menyimpan.';
            if (Object.keys(this.fieldErrors).length) return;

            this.saving = true;
            const payload = new FormData();
            // Saat edit, kolom pilihan yang dikosongkan tetap dikirim (kosong) agar nilai lamanya terhapus.
            const bolehDikosongkan = ['sumber_dana_id', 'kewenangan', 'ruas_jalan', 'tahun_anggaran', 'tanggal_diterima', 'tanggal_pasang'];
            Object.entries(this.form).forEach(([key, value]) => {
                if (value !== null && value !== '') payload.append(key, value);
                else if (this.editing && bolehDikosongkan.includes(key)) payload.append(key, '');
            });
            // File hanya terbaca lewat POST, jadi edit memakai method spoofing.
            if (this.editing) payload.append('_method', 'PUT');
            try {
                await window.axios.post(this.editing ? `/assets/rambu/${this.id}` : '/assets/rambu', payload);
                window.location.href = `/assets/rambu?success=${this.editing ? 'updated' : 'created'}`;
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.fieldErrors = Object.fromEntries(Object.entries(errors).map(([key, value]) => [key, value[0]]));
                this.error = this.message(e);
            } finally {
                this.saving = false;
            }
        },
        message(e) { return e.response?.data?.message || e.message || 'Terjadi kesalahan. Silakan coba lagi.'; },
    };
}
</script>
