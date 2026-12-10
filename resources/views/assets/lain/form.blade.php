@extends('layouts.app')
@php($judul = ($aset ? 'Ubah ' : 'Tambah ').$jenisAset->nama)
@section('title', $judul)
@section('page-title', $judul)
@section('content')
@include('components.location-marker')
{{-- Form aset dari jenis tambahan: data dan titik di peta saja (tanpa foto, kode QR, dan aduan). --}}
<div class="mb-7"><p class="text-sm text-slate-600">{{ $aset ? $aset->kode() : 'Catat aset baru ke inventaris' }}</p><h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900">{{ $judul }}</h2></div>
<x-referensi-desa />
<div x-data="asetLainForm(@js(['id' => $jenisAset->id, 'nama' => $jenisAset->nama]), @js($aset?->only(['id', 'desa_id', 'sumber_dana_id', 'kewenangan', 'alamat', 'ruas_jalan', 'latitude', 'longitude', 'tahun_anggaran', 'tanggal_diterima', 'tanggal_pasang', 'status'])))" x-init="init()" x-cloak>
    <x-alert message="error" class="mb-5" />

    <form @submit.prevent="submit" class="space-y-6" novalidate>
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-navy-900">Informasi aset</h3>
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-searchable-select id="desa-search" label="Desa" model="form.desa_id" options="desaOptions" placeholder="Cari desa..." required error="fieldErrors.desa_id" empty-text="Desa tidak ditemukan" />
                <x-searchable-select id="sumber_dana_search" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Boleh dikosongkan" error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" />
                <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" />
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
                    <p class="mt-1 text-xs text-slate-600">Klik lokasi {{ $jenisAset->nama }} pada peta untuk mengisi koordinat. Boleh dikosongkan, tapi aset tanpa titik tidak tampil di peta.</p>
                    <div id="aset-lain-location-map" class="mt-3 h-64 w-full overflow-hidden rounded-lg bg-[#dbe7e5]"></div>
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
                    <label for="latitude" class="field-label">Latitude</label>
                    <input id="latitude" x-model="form.latitude" type="text" inputmode="decimal" class="field-input" placeholder="-7.6786">
                    <p x-show="fieldErrors.latitude" class="field-error" x-text="fieldErrors.latitude"></p>
                </div>
                <div>
                    <label for="longitude" class="field-label">Longitude</label>
                    <input id="longitude" x-model="form.longitude" type="text" inputmode="decimal" class="field-input" placeholder="109.6565">
                    <p x-show="fieldErrors.longitude" class="field-error" x-text="fieldErrors.longitude"></p>
                </div>
                <div>
                    <label for="tahun_anggaran" class="field-label">Tahun anggaran</label>
                    <input id="tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" x-model="form.tahun_anggaran" class="field-input" placeholder="Contoh: 2026">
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
                <div>
                    <label for="tanggal_diterima" class="field-label">Tanggal diterima</label>
                    <input id="tanggal_diterima" x-model="form.tanggal_diterima" type="date" class="field-input">
                </div>
                <div>
                    <label for="tanggal_pasang" class="field-label">Tanggal pasang</label>
                    <input id="tanggal_pasang" x-model="form.tanggal_pasang" type="date" class="field-input">
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <a href="{{ route('assets.lain.index', $jenisAset) }}" class="action-button">Batal</a>
            <button type="submit" :disabled="saving" class="action-button-primary disabled:cursor-not-allowed disabled:opacity-60" x-text="saving ? 'Menyimpan...' : 'Simpan'">Simpan</button>
        </div>
    </form>
</div>
<script>
function asetLainForm(jenis, aset) {
    const tanggal = (value) => (value ? String(value).slice(0, 10) : '');
    return {
        ...window.isiAlamatDariPeta(),
        kunciAset: aset ? `lain-${aset.id}` : null,
        jenis, aset, saving: false, error: '', locationError: '', fieldErrors: {},
        map: null, locationMarker: null, lookups: { desa: [], sumberDana: [] },
        form: {
            desa_id: String(aset?.desa_id ?? ''), sumber_dana_id: String(aset?.sumber_dana_id ?? ''), kewenangan: aset?.kewenangan ?? '', alamat: aset?.alamat ?? '', ruas_jalan: aset?.ruas_jalan ?? '',
            latitude: aset?.latitude ?? '', longitude: aset?.longitude ?? '', tahun_anggaran: aset?.tahun_anggaran ?? '',
            tanggal_diterima: tanggal(aset?.tanggal_diterima), tanggal_pasang: tanggal(aset?.tanggal_pasang), status: aset?.status ?? 'baik',
        },
        async init() {
            try {
                const [desa, sumber] = await Promise.all([(window.referensiDesa?.() ?? window.axios.get('/referensi/desa')), window.axios.get('/referensi/sumber-dana')]);
                this.lookups.desa = Array.isArray(desa.data) ? desa.data : (desa.data?.data || []);
                this.lookups.sumberDana = Array.isArray(sumber.data) ? sumber.data : (sumber.data?.data || []);
            } catch (e) {
                this.error = 'Daftar desa atau sumber dana gagal dimuat. Muat ulang halaman.';
            }
            this.$watch('form.desa_id', (id) => this.focusOnDesa(this.lookups.desa.find((desa) => String(desa.id) === String(id))));
            this.initLocationMap();
        },
        get desaOptions() { return this.lookups.desa.map((desa) => ({ value: desa.id, label: `${desa.desa} — ${desa.kecamatan?.kecamatan || desa.kec_dtks || '-'}` })); },
        get sumberOptions() { return this.lookups.sumberDana.map((source) => ({ value: source.id, label: source.nama_sumber })); },
        initLocationMap() {
            if (this.map || !window.Leaflet) return;
            this.map = window.Leaflet.map('aset-lain-location-map', { center: [-7.6786, 109.6565], zoom: 11, scrollWheelZoom: false, minZoom: 9, maxZoom: 18 });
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
            }
            if (recenter) this.map.setView([lat, lng], Math.max(this.map.getZoom(), 13));
        },
        clearLocation() {
            this.form.latitude = '';
            this.form.longitude = '';
            this.locationMarker?.remove();
            this.locationMarker = null;
        },
        focusOnDesa(desa) {
            if (!this.map || this.locationMarker) return;
            const lat = Number.parseFloat(desa?.latitude);
            const lng = Number.parseFloat(desa?.longitude);
            if (Number.isFinite(lat) && Number.isFinite(lng)) this.map.setView([lat, lng], 13);
        },
        useMyLocation() {
            if (!navigator.geolocation) { this.locationError = 'Browser tidak mendukung lokasi.'; return; }
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.setLocation(position.coords.latitude, position.coords.longitude);
                    this.isiDariPeta(position.coords.latitude, position.coords.longitude);
                },
                () => { this.locationError = 'Izin lokasi ditolak atau lokasi tidak tersedia.'; },
            );
        },
        async submit() {
            this.error = '';
            this.fieldErrors = {};
            if (!this.form.desa_id) this.fieldErrors.desa_id = 'Desa wajib dipilih.';
            if (!String(this.form.alamat).trim()) this.fieldErrors.alamat = 'Alamat wajib diisi.';
            if (Object.keys(this.fieldErrors).length) { this.error = 'Lengkapi field wajib sebelum menyimpan.'; return; }

            this.saving = true;
            // Kolom kosong dikirim sebagai null agar isian yang dihapus ikut terhapus saat diubah.
            const payload = Object.fromEntries(Object.entries(this.form).map(([key, value]) => [key, String(value ?? '').trim() === '' ? null : value]));
            try {
                if (aset) await window.axios.put(`/assets/lain/${jenis.id}/${aset.id}`, payload);
                else await window.axios.post(`/assets/lain/${jenis.id}`, payload);
                window.location.href = `/assets/lain/${jenis.id}?success=${aset ? 'updated' : 'created'}`;
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.fieldErrors = Object.fromEntries(Object.entries(errors).map(([key, value]) => [key, value[0]]));
                this.error = e.response?.data?.message || 'Gagal menyimpan. Coba lagi.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
