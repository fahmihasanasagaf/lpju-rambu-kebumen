@extends('layouts.app')
@section('title', "Tambah {$jenis['label']} per Ruas Jalan")
@section('page-title', "Tambah {$jenis['label']} per ruas jalan")
@section('content')
{{-- Satu ruas jalan, banyak titik: kolom bersama diisi sekali, lalu setiap klik di peta menjadi satu aset. --}}
@php($pilihanJenis = match ($jenis['key']) { 'rambu' => config('rambu-jenis.kategori'), 'apil' => config('aset.jenis_apil'), default => null })
<div x-data="assetBatch(@js($jenis), @js(\App\Http\Requests\AssetBatchRequest::MAX_TITIK))" x-init="init()" x-cloak>
    <x-page-header eyebrow="Catat beberapa {{ $jenis['nama'] }} di satu ruas jalan sekaligus" title="Tambah {{ $jenis['label'] }} per ruas jalan">
        <a href="{{ route("assets.{$jenis['key']}.create") }}" class="action-button">Tambah satu per satu</a>
    </x-page-header>

    <x-alert message="error" class="mb-5" />
    <x-alert type="warning" message="lookupError" class="mb-5" />

    <form @submit.prevent="submit" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]" novalidate>
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6 xl:order-2">
            <h3 class="font-semibold text-navy-900">1. Data yang sama untuk semua titik</h3>
            <div class="mt-5 grid gap-4">
                <x-searchable-select id="batch-desa" label="Desa" model="form.desa_id" options="desaOptions" placeholder="Cari desa..." required error="fieldErrors.desa_id" empty-text="Desa tidak ditemukan" class="z-30" />
                <x-searchable-select id="batch-sumber" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Cari sumber dana..." required error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" class="z-20" />
                @if ($pilihanJenis)
                    @php($field = $jenis['key'] === 'rambu' ? 'jenis_rambu' : 'jenis_apil')
                    <div>
                        <label for="batch-jenis" class="field-label">Jenis {{ $jenis['key'] === 'rambu' ? 'rambu' : 'APIL' }} <span class="text-red-500">*</span></label>
                        <select id="batch-jenis" x-model="form.{{ $field }}" class="field-input" required>
                            <option value="">Pilih jenis</option>
                            @foreach ($pilihanJenis as $pilihan)
                                <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                            @endforeach
                        </select>
                        <p x-show="fieldErrors.{{ $field }}" class="field-error" x-text="fieldErrors.{{ $field }}"></p>
                    </div>
                @endif
                <div>
                    <label for="batch-alamat" class="field-label">Ruas jalan / alamat <span class="text-red-500">*</span></label>
                    <input id="batch-alamat" x-model="form.alamat" type="text" maxlength="255" class="field-input" placeholder="Jl. Pemuda" required>
                    <p x-show="fieldErrors.alamat" class="field-error" x-text="fieldErrors.alamat"></p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="batch-tahun" class="field-label">Tahun anggaran</label>
                        <input id="batch-tahun" x-model.number="form.tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" class="field-input" placeholder="2026">
                        <p x-show="fieldErrors.tahun_anggaran" class="field-error" x-text="fieldErrors.tahun_anggaran"></p>
                    </div>
                    <div>
                        <label for="batch-pasang" class="field-label">Tanggal pasang</label>
                        <input id="batch-pasang" x-model="form.tanggal_pasang" type="date" class="field-input">
                    </div>
                </div>
                <div>
                    <label for="batch-status" class="field-label">Status</label>
                    <select id="batch-status" x-model="form.status" class="field-input">
                        <option value="baik">Baik</option>
                        <option value="rusak">Rusak</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6 xl:order-1">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-navy-900">2. Tandai titik {{ $jenis['label'] }} di peta</h3>
                    <p class="mt-1 text-xs text-slate-600">Klik peta di setiap lokasi {{ $jenis['label'] }}. Di lapangan, tekan "Tambah lokasi saya" di setiap tiang.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="addMyLocation()" :disabled="locating" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700 disabled:opacity-60" x-text="locating ? 'Mencari lokasi...' : 'Tambah lokasi saya'">Tambah lokasi saya</button>
                    <button type="button" @click="undo()" :disabled="!points.length" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700 disabled:opacity-40">Batalkan titik terakhir</button>
                </div>
            </div>
            <div id="batch-map" class="mt-4 h-[420px] w-full overflow-hidden rounded-xl bg-[#dbe7e5]"></div>
            <p x-show="locationError" class="mt-2 text-xs text-red-600" x-text="locationError"></p>
            <p x-show="fieldErrors.titik" class="field-error" x-text="fieldErrors.titik"></p>

            <div class="mt-4 flex items-center justify-between">
                <p class="text-sm font-semibold text-navy-900"><span x-text="points.length"></span> titik ditandai</p>
                <p class="text-xs text-slate-500" x-text="`Maksimal ${maxPoints} titik sekali simpan`"></p>
            </div>
            <ol x-show="points.length" class="mt-3 max-h-56 divide-y divide-border overflow-y-auto rounded-xl border border-border text-sm">
                <template x-for="(point, index) in points" :key="point.id">
                    <li class="flex items-center justify-between gap-3 px-4 py-2">
                        <span class="flex items-center gap-3">
                            <span class="batch-point-badge" x-text="index + 1"></span>
                            <span class="tabular-nums text-slate-600" x-text="`${point.latitude}, ${point.longitude}`"></span>
                        </span>
                        <button type="button" @click="remove(point.id)" class="text-xs font-semibold text-red-600 hover:underline" :aria-label="`Hapus titik ${index + 1}`">Hapus</button>
                    </li>
                </template>
            </ol>
        </section>

        <div class="flex justify-end gap-3 xl:order-3 xl:col-span-2">
            <a href="{{ route("assets.{$jenis['key']}.index") }}" class="action-button">Batal</a>
            <button type="submit" :disabled="saving || !points.length" class="action-button-primary disabled:opacity-60" x-text="saving ? 'Menyimpan...' : `Simpan ${points.length} ${jenis.label}`">Simpan</button>
        </div>
    </form>
</div>
<script>
function assetBatch(jenis, maxPoints) {
    return {
        jenis, maxPoints,
        form: { desa_id: '', sumber_dana_id: '', jenis_rambu: '', jenis_apil: '', alamat: '', tahun_anggaran: '', tanggal_pasang: '', status: 'baik' },
        lookups: { desa: [], sumberDana: [] },
        points: [], markers: {}, nextId: 1, map: null,
        saving: false, locating: false, error: '', lookupError: '', locationError: '', fieldErrors: {},
        async init() {
            this.$watch('form.desa_id', (id) => this.focusOnDesa(id));
            const [desa, sumber] = await Promise.all([
                window.axios.get('/referensi/desa').catch(() => null),
                window.axios.get('/referensi/sumber-dana').catch(() => null),
            ]);
            this.lookups.desa = Array.isArray(desa?.data) ? desa.data : [];
            this.lookups.sumberDana = Array.isArray(sumber?.data) ? sumber.data : [];
            if (!desa || !sumber) this.lookupError = 'Daftar desa atau sumber dana gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
            this.initMap();
        },
        get desaOptions() { return this.lookups.desa.map((desa) => ({ value: desa.id, label: `${desa.desa} — ${desa.kecamatan?.kecamatan || desa.kec_dtks || '-'}` })); },
        get sumberOptions() { return this.lookups.sumberDana.map((source) => ({ value: source.id, label: source.nama_sumber })); },
        initMap() {
            if (this.map || !window.Leaflet) return;
            this.map = window.Leaflet.map('batch-map', { center: [-7.6786, 109.6565], zoom: 11, minZoom: 9, maxZoom: 19 });
            window.Leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(this.map);
            this.map.on('click', (event) => this.add(event.latlng.lat, event.latlng.lng));
            setTimeout(() => this.map.invalidateSize(), 100);
        },
        focusOnDesa(id) {
            const desa = this.lookups.desa.find((item) => String(item.id) === String(id));
            const lat = Number.parseFloat(desa?.latitude);
            const lng = Number.parseFloat(desa?.longitude);
            if (this.map && !this.points.length && Number.isFinite(lat) && Number.isFinite(lng)) this.map.setView([lat, lng], 15);
        },
        add(lat, lng) {
            if (this.points.length >= this.maxPoints) {
                this.locationError = `Maksimal ${this.maxPoints} titik sekali simpan. Simpan dulu, lalu lanjutkan.`;
                return;
            }
            this.locationError = '';
            delete this.fieldErrors.titik;
            const point = { id: this.nextId++, latitude: lat.toFixed(6), longitude: lng.toFixed(6) };
            this.points.push(point);
            this.markers[point.id] = window.Leaflet.marker([lat, lng], { icon: this.icon(this.points.length) }).addTo(this.map);
        },
        remove(id) {
            this.markers[id]?.remove();
            delete this.markers[id];
            this.points = this.points.filter((point) => point.id !== id);
            // Nomor di peta mengikuti urutan daftar setelah ada yang dihapus.
            this.points.forEach((point, index) => this.markers[point.id]?.setIcon(this.icon(index + 1)));
        },
        undo() { if (this.points.length) this.remove(this.points[this.points.length - 1].id); },
        icon(number) {
            return window.Leaflet.divIcon({ className: '', iconSize: [28, 28], iconAnchor: [14, 14], html: `<span class="batch-point-badge batch-point-badge--map">${number}</span>` });
        },
        addMyLocation() {
            if (!navigator.geolocation) {
                this.locationError = 'Browser tidak mendukung lokasi.';
                return;
            }
            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.locating = false;
                    this.add(position.coords.latitude, position.coords.longitude);
                    this.map.setView([position.coords.latitude, position.coords.longitude], Math.max(this.map.getZoom(), 17));
                },
                () => { this.locating = false; this.locationError = 'Izin lokasi ditolak atau lokasi tidak tersedia.'; },
                { enableHighAccuracy: true, timeout: 15000 },
            );
        },
        clientErrors() {
            if (!this.form.desa_id) return { desa_id: 'Desa wajib dipilih.' };
            if (!this.form.sumber_dana_id) return { sumber_dana_id: 'Sumber dana wajib dipilih.' };
            if (jenis.key === 'rambu' && !this.form.jenis_rambu) return { jenis_rambu: 'Jenis rambu wajib dipilih.' };
            if (jenis.key === 'apil' && !this.form.jenis_apil) return { jenis_apil: 'Jenis APIL wajib dipilih.' };
            if (!String(this.form.alamat).trim()) return { alamat: 'Ruas jalan wajib diisi.' };
            if (!this.points.length) return { titik: 'Tandai minimal satu titik aset di peta.' };
            return null;
        },
        async submit() {
            this.error = '';
            this.fieldErrors = this.clientErrors() || {};
            if (Object.keys(this.fieldErrors).length) {
                this.error = 'Lengkapi data yang ditandai sebelum menyimpan.';
                return;
            }
            this.saving = true;
            const shared = Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== '' && value !== null));
            try {
                const response = await window.axios.post(`/assets/${jenis.key}/batch`, { ...shared, titik: this.points.map(({ latitude, longitude }) => ({ latitude, longitude })) });
                try { sessionStorage.setItem('asset-batch-notice', response.data.message); } catch (e) { /* pesan umum dipakai bila penyimpanan diblokir */ }
                window.location.href = `/assets/${jenis.key}?success=batch`;
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.fieldErrors = Object.fromEntries(Object.entries(errors).map(([key, value]) => [key.startsWith('titik') ? 'titik' : key, value[0]]));
                this.error = e.response?.data?.message || 'Gagal menyimpan. Periksa koneksi lalu coba lagi.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
