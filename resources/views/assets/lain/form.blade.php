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

    <form @submit.prevent="submit" class="space-y-5" novalidate>
        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
            <div class="space-y-5">
                <x-lokasi-peta id="aset-lain-location-map" :label="$jenisAset->nama" :wajib="false" />
            </div>

            <div class="space-y-5">
                <x-form-section icon="data" judul="Data aset" keterangan="Jenis, alamat, dan kondisinya.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-ruas-jalan-field />
                        <div class="sm:col-span-2">
                            <label for="alamat" class="field-label">Alamat / patokan <span class="text-red-500">*</span></label>
                            <input id="alamat" x-model="form.alamat" type="text" maxlength="255" class="field-input" placeholder="Contoh: depan SD Adikarso 2" required>
                            <p x-show="fieldErrors.alamat" class="field-error" x-text="fieldErrors.alamat"></p>
                        </div>
                        <x-searchable-select id="desa-search" label="Desa" model="form.desa_id" options="desaOptions" placeholder="Cari desa..." required error="fieldErrors.desa_id" empty-text="Desa tidak ditemukan" class="sm:col-span-2" />
                        <x-status-pilihan model="form.status" class="sm:col-span-2" />
                    </div>
                </x-form-section>

                <x-form-section icon="anggaran" judul="Anggaran dan pemasangan" keterangan="Boleh dikosongkan dan dilengkapi nanti.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" />
                        <x-searchable-select id="sumber_dana_search" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Pilih sumber dana" error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" />
                        <div class="sm:col-span-2">
                            <label for="tahun_anggaran" class="field-label">Tahun anggaran</label>
                            <input id="tahun_anggaran" name="tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" x-model.number="form.tahun_anggaran" class="field-input" placeholder="Contoh: 2026">
                            <p x-show="fieldErrors.tahun_anggaran" class="field-error" x-text="fieldErrors.tahun_anggaran"></p>
                        </div>
                        <div>
                            <label for="tanggal_diterima" class="field-label">Tanggal diterima</label>
                            <input id="tanggal_diterima" x-model="form.tanggal_diterima" type="date" class="field-input">
                            <p x-show="fieldErrors.tanggal_diterima" class="field-error" x-text="fieldErrors.tanggal_diterima"></p>
                        </div>
                        <div>
                            <label for="tanggal_pasang" class="field-label">Tanggal pasang</label>
                            <input id="tanggal_pasang" x-model="form.tanggal_pasang" type="date" class="field-input">
                            <p x-show="fieldErrors.tanggal_pasang" class="field-error" x-text="fieldErrors.tanggal_pasang"></p>
                        </div>
                    </div>
                </x-form-section>
            </div>
        </div>

        <x-form-simpan :batal="route('assets.lain.index', $jenisAset)" teks="'Simpan'" />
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
            this.map = window.Leaflet.map('aset-lain-location-map', { center: [-7.6786, 109.6565], zoom: 11, minZoom: 9, maxZoom: 18 });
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
            if (Object.keys(this.fieldErrors).length) { this.error = 'Lengkapi kolom wajib sebelum menyimpan.'; return; }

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
