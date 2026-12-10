@extends('layouts.app')
@section('title', 'Tambah Aset per Ruas Jalan')
@section('page-title', 'Tambah aset per ruas jalan')
@section('content')
{{--
    Satu ruas jalan, banyak titik. Setiap klik di peta menjadi satu aset sesuai jenis yang sedang dipilih.
    "Data awal" mengisi otomatis setiap titik; klik titik untuk mengisi data yang berbeda khusus titik itu.
--}}
@php($jenisAset = $jenisAset->map(fn ($item) => [...$item, 'wajibKategori' => isset(\App\Models\KategoriAset::KOLOM[$item['key']]) && \App\Models\KategoriAset::namaUntuk($item['key']) !== []]))
<x-referensi-desa />
<div x-data="ruasJalan(@js($jenisAset), @js($jenisAwal), @js(\App\Http\Requests\RuasJalanRequest::MAX_TITIK), @js(\App\Http\Requests\RuasJalanRequest::MAX_FOTO))" x-init="init()" x-cloak>
    <x-page-header eyebrow="Catat beberapa aset di satu ruas jalan sekaligus" title="Tambah aset per ruas jalan">
        <a :href="`${current.url}/create`" class="action-button">Tambah satu per satu</a>
    </x-page-header>

    <x-alert message="error" class="mb-5" />
    <x-alert type="warning" message="lookupError" class="mb-5" />

    <form @submit.prevent="submit" class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_380px]" novalidate>
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6 xl:order-2 xl:self-start">
            <h3 class="font-semibold text-navy-900">Data awal untuk setiap titik</h3>
            <p class="mt-1 text-xs text-slate-600">Otomatis dipakai semua titik. Kalau ada titik yang berbeda, klik titiknya lalu ubah datanya sendiri.</p>
            <div class="mt-5 grid grid-cols-1 gap-4">
                <x-searchable-select id="ruas-desa" label="Desa" model="form.desa_id" options="desaOptions" placeholder="Cari desa..." required error="fieldErrors.desa_id" empty-text="Desa tidak ditemukan" />
                <x-searchable-select id="ruas-sumber" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Boleh dikosongkan" error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" />
                <x-kewenangan-select id="ruas-kewenangan" model="form.kewenangan" />
                <div>
                    <label for="ruas-alamat" class="field-label">Ruas jalan / alamat <span class="text-red-500">*</span></label>
                    <input id="ruas-alamat" x-model="form.alamat" type="text" maxlength="255" class="field-input" placeholder="Terisi otomatis dari titik pertama, atau ketik sendiri" required>
                    <p x-show="fieldErrors.alamat" class="field-error" x-text="fieldErrors.alamat"></p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ruas-tahun" class="field-label">Tahun anggaran</label>
                        <input id="ruas-tahun" x-model.number="form.tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" class="field-input" placeholder="2026">
                    </div>
                    <div>
                        <label for="ruas-pasang" class="field-label">Tanggal pasang</label>
                        <input id="ruas-pasang" x-model="form.tanggal_pasang" type="date" class="field-input">
                    </div>
                </div>
                <div>
                    <label for="ruas-status" class="field-label">Status</label>
                    <select id="ruas-status" x-model="form.status" class="field-input">
                        <option value="baik">Baik</option>
                        <option value="rusak">Rusak</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6 xl:order-1">
            <h3 class="font-semibold text-navy-900">Pilih aset yang akan ditandai</h3>
            <div class="mt-4 flex flex-wrap gap-2" role="radiogroup" aria-label="Jenis aset yang ditandai">
                <template x-for="item in jenisAset" :key="item.key">
                    <button type="button" role="radio" :aria-checked="(jenis === item.key).toString()" @click="jenis = item.key" class="inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition-colors" :class="jenis === item.key ? 'border-navy-900 bg-navy-900 text-white' : 'border-border bg-white text-slate-700 hover:bg-slate-50'">
                        <span class="ruas-dot" :class="`ruas-dot--${item.key}`" aria-hidden="true"></span>
                        <span x-text="item.label"></span>
                        <span class="rounded-full px-2 text-xs" :class="jenis === item.key ? 'bg-white/15' : 'bg-slate-100 text-slate-500'" x-text="countOf(item.key)"></span>
                    </button>
                </template>
            </div>
            {{-- Kategori per jenis aset dari Master data; yang tampil hanya milik jenis yang sedang dipilih. --}}
            <div class="mt-4">
                @foreach (config('aset.label') as $key => $label)
                    <div x-show="jenis === '{{ $key }}'">
                        <x-kategori-select :jenis="$key" :label="$label" model="kategori.{{ $key }}" />
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-start justify-between gap-3 border-t border-border pt-5">
                <div>
                    <h3 class="font-semibold text-navy-900">Tandai titiknya di peta</h3>
                    <p class="mt-1 text-xs text-slate-600">Klik peta di setiap lokasi <span x-text="pilihanLabel"></span>. Klik titik untuk mengisi datanya; geser titik bila posisinya kurang pas.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="addMyLocation()" :disabled="locating" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700 disabled:opacity-60" x-text="locating ? 'Mencari lokasi...' : 'Tambah lokasi saya'">Tambah lokasi saya</button>
                    <button type="button" @click="undo()" :disabled="!points.length" class="min-h-10 rounded-lg border border-border bg-white px-3 text-xs font-semibold text-slate-700 disabled:opacity-40">Batalkan titik terakhir</button>
                </div>
            </div>
            <div id="ruas-map" class="mt-4 h-[420px] w-full overflow-hidden rounded-xl bg-[#dbe7e5]"></div>
            <p x-show="locationError" class="mt-2 text-xs text-red-600" x-text="locationError"></p>
            <p x-show="fieldErrors.titik" class="field-error" x-text="fieldErrors.titik"></p>

            {{-- Data khusus satu titik: kosong berarti ikut data awal. --}}
            <template x-if="selected">
                <div class="mt-4 rounded-xl border-2 border-navy-900/15 bg-slate-50 p-4" x-ref="editor">
                    <div class="flex items-center justify-between gap-3">
                        <p class="flex items-center gap-3 font-semibold text-navy-900">
                            <span class="ruas-badge" :class="`ruas-badge--${selected.jenis}`" x-text="selectedNumber"></span>
                            <span x-text="`Data titik ${selectedNumber} · ${labelOf(selected.jenis)}`"></span>
                        </p>
                        <button type="button" @click="selectedId = null" class="action-button">Selesai</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Kolom yang dikosongkan ikut data awal.</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach (config('aset.label') as $key => $label)
                            <template x-if="selected.jenis === '{{ $key }}'">
                                <div class="sm:col-span-2">
                                    <x-kategori-select :jenis="$key" :label="$label" model="selected.kategori" id-prefix="titik-kategori" />
                                </div>
                            </template>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="titik-alamat" class="field-label">Alamat / patokan titik ini</label>
                            <input id="titik-alamat" x-model="selected.data.alamat" type="text" maxlength="255" class="field-input" :placeholder="form.alamat ? `Ikut data awal: ${form.alamat}` : 'Contoh: Jl. Pemuda depan SD 1'">
                        </div>
                        <x-ruas-jalan-field id="titik-ruas-jalan" model="selected.jalan" loading="selected.mencari" dekat="selected.dekat" />
                        <x-searchable-select id="titik-desa" label="Desa" model="selected.data.desa_id" options="desaOptions" placeholder="Ikut data awal" empty-text="Desa tidak ditemukan" />
                        <x-searchable-select id="titik-sumber" label="Sumber dana" model="selected.data.sumber_dana_id" options="sumberOptions" placeholder="Ikut data awal" empty-text="Sumber dana tidak ditemukan" />
                        <div>
                            <label for="titik-tahun" class="field-label">Tahun anggaran</label>
                            <input id="titik-tahun" x-model.number="selected.data.tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" class="field-input" :placeholder="form.tahun_anggaran ? `Ikut data awal: ${form.tahun_anggaran}` : 'Ikut data awal'">
                        </div>
                        <div>
                            <label for="titik-pasang" class="field-label">Tanggal pasang</label>
                            <input id="titik-pasang" x-model="selected.data.tanggal_pasang" type="date" class="field-input">
                        </div>
                        <div>
                            <label for="titik-status" class="field-label">Status</label>
                            <select id="titik-status" x-model="selected.data.status" class="field-input">
                                <option value="" x-text="`Ikut data awal (${form.status})`"></option>
                                <option value="baik">Baik</option>
                                <option value="rusak">Rusak</option>
                                <option value="perbaikan">Perbaikan</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2" x-show="!selected.jenis.startsWith('lain-')">
                            <span class="field-label">Foto titik ini</span>
                            <div class="flex flex-wrap items-center gap-3">
                                <a x-show="selected.fotoUrl" :href="selected.fotoUrl" target="_blank" rel="noreferrer"><img :src="selected.fotoUrl" alt="Foto titik" class="h-20 w-28 rounded-lg border border-border object-cover"></a>
                                <label class="action-button cursor-pointer" :class="fotoBusy && 'pointer-events-none opacity-60'">
                                    <span x-text="fotoBusy ? 'Memproses foto...' : (selected.fotoUrl ? 'Ganti foto' : 'Ambil / pilih foto')"></span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="setFoto(selected, $event)">
                                </label>
                                <button type="button" x-show="selected.fotoUrl" @click="clearFoto(selected)" class="text-xs font-semibold text-red-600 hover:underline">Hapus foto</button>
                            </div>
                            <p class="mt-1 text-xs text-slate-500" x-text="`Foto diperkecil otomatis sebelum diunggah. Maksimal ${maxFoto} foto sekali simpan.`"></p>
                            <p x-show="fotoError" class="field-error" x-text="fotoError"></p>
                        </div>
                        <div>
                            <span class="field-label">Koordinat</span>
                            <p class="field-input flex items-center bg-white tabular-nums text-slate-600" x-text="`${selected.latitude}, ${selected.longitude}`"></p>
                        </div>
                    </div>
                </div>
            </template>

            <div class="mt-4 flex items-center justify-between">
                <p class="text-sm font-semibold text-navy-900"><span x-text="points.length"></span> titik ditandai</p>
                <p class="text-xs text-slate-500" x-text="`Maksimal ${maxPoints} titik sekali simpan`"></p>
            </div>
            <ol x-show="points.length" class="mt-3 max-h-72 divide-y divide-border overflow-y-auto rounded-xl border border-border text-sm">
                <template x-for="(point, index) in points" :key="point.id">
                    <li class="flex items-center justify-between gap-3 px-4 py-2" :class="point.id === selectedId ? 'bg-slate-100' : 'hover:bg-slate-50'">
                        <button type="button" @click="select(point.id)" class="flex min-w-0 flex-1 items-center gap-3 text-left" :aria-label="`Ubah data titik ${index + 1}`">
                            <span class="ruas-badge" :class="`ruas-badge--${point.jenis}`" x-text="index + 1"></span>
                            <span class="min-w-0">
                                <span class="block font-medium text-navy-900" x-text="`${labelOf(point.jenis)}${point.kategori ? ' · ' + point.kategori : ''}`"></span>
                                <span class="block truncate text-xs text-slate-500" x-text="summary(point)"></span>
                            </span>
                            <span class="ml-auto flex shrink-0 gap-1">
                                <span x-show="point.fotoUrl" class="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-800">Foto</span>
                                <span x-show="hasOwnData(point)" class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Data sendiri</span>
                            </span>
                        </button>
                        <span class="flex shrink-0 gap-3">
                            <button type="button" @click="select(point.id)" class="text-xs font-semibold text-teal-700 hover:underline">Ubah</button>
                            <button type="button" @click="remove(point.id)" class="text-xs font-semibold text-red-600 hover:underline" :aria-label="`Hapus titik ${index + 1}`">Hapus</button>
                        </span>
                    </li>
                </template>
            </ol>
        </section>

        <div class="flex justify-end gap-3 xl:order-3 xl:col-span-2">
            <a :href="current.url" class="action-button">Batal</a>
            <button type="submit" :disabled="saving || !points.length" class="action-button-primary disabled:opacity-60" x-text="saving ? 'Menyimpan...' : `Simpan ${points.length} aset`">Simpan</button>
        </div>
    </form>
</div>
<script>
function ruasJalan(jenisAset, jenisAwal, maxPoints, maxFoto) {
    const kosong = () => ({ desa_id: '', sumber_dana_id: '', alamat: '', tahun_anggaran: '', tanggal_pasang: '', status: '' });
    // File foto disimpan di luar state Alpine: FormData menolak File yang dibungkus proxy reaktif.
    const fotos = new Map();

    /** Foto kamera HP bisa beberapa MB; perkecil ke sisi terpanjang 1600 px (JPEG) agar banyak foto muat dalam satu kiriman. */
    async function kecilkanFoto(file) {
        const bitmap = await createImageBitmap(file).catch(() => null);
        if (!bitmap) return file;
        const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
        return blob ? new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    }

    return {
        jenisAset, maxPoints, maxFoto, fotoBusy: false, fotoError: '',
        jenis: jenisAwal,
        kategori: Object.fromEntries(jenisAset.map((item) => [item.key, ''])),
        form: { desa_id: '', sumber_dana_id: '', kewenangan: '', alamat: '', tahun_anggaran: '', tanggal_pasang: '', status: 'baik' },
        lookups: { desa: [], sumberDana: [] },
        points: [], markers: {}, nextId: 1, map: null, selectedId: null,
        // Nilai data awal yang terisi otomatis dari peta; selama belum diubah petugas, titik di jalan/desa lain diberi data sendiri.
        otomatis: { alamat: '', desa_id: '' },
        saving: false, locating: false, error: '', lookupError: '', locationError: '', fieldErrors: {},
        async init() {
            this.$watch('form.desa_id', (id) => this.focusOnDesa(id));
            this.$watch('jenis', () => { this.locationError = ''; });
            this.$watch('selectedId', () => this.refreshIcons());
            const [desa, sumber] = await Promise.all([
                (window.referensiDesa?.() ?? window.axios.get('/referensi/desa')).catch(() => null),
                window.axios.get('/referensi/sumber-dana').catch(() => null),
            ]);
            this.lookups.desa = Array.isArray(desa?.data) ? desa.data : [];
            this.lookups.sumberDana = Array.isArray(sumber?.data) ? sumber.data : [];
            if (!desa || !sumber) this.lookupError = 'Daftar desa atau sumber dana gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
            this.initMap();
        },
        get desaOptions() { return this.lookups.desa.map((desa) => ({ value: desa.id, label: `${desa.desa} — ${desa.kecamatan?.kecamatan || desa.kec_dtks || '-'}` })); },
        get sumberOptions() { return this.lookups.sumberDana.map((source) => ({ value: source.id, label: source.nama_sumber })); },
        get current() { return this.jenisAset.find((item) => item.key === this.jenis); },
        get pilihanLabel() { return this.kategori[this.jenis] ? `${this.current.label} ${this.kategori[this.jenis]}` : this.current.label; },
        get selected() { return this.points.find((point) => point.id === this.selectedId) || null; },
        get selectedNumber() { return this.points.findIndex((point) => point.id === this.selectedId) + 1; },
        labelOf(key) { return this.jenisAset.find((item) => item.key === key)?.label || key; },
        countOf(key) { return this.points.filter((point) => point.jenis === key).length; },
        /** Data yang akan tersimpan untuk satu titik: data sendiri, sisanya dari data awal. */
        effective(point) {
            const own = Object.fromEntries(Object.entries(point.data).filter(([, value]) => value !== '' && value !== null));
            return { ...this.form, ...own };
        },
        hasOwnData(point) { return Object.values(point.data).some((value) => value !== '' && value !== null); },
        summary(point) {
            const data = this.effective(point);
            const desa = this.lookups.desa.find((item) => String(item.id) === String(data.desa_id))?.desa;
            return [data.alamat || 'Alamat belum diisi', desa, data.status].filter(Boolean).join(' · ');
        },
        initMap() {
            if (this.map || !window.Leaflet) return;
            this.map = window.Leaflet.map('ruas-map', { center: [-7.6786, 109.6565], zoom: 11, minZoom: 9, maxZoom: 19 });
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
            if (this.current.wajibKategori && !this.kategori[this.jenis]) {
                this.locationError = `Pilih jenis ${this.current.label} dulu sebelum menandai titik.`;
                return;
            }
            this.locationError = '';
            delete this.fieldErrors.titik;
            const point = { id: this.nextId++, jenis: this.jenis, kategori: this.kategori[this.jenis] || null, latitude: lat.toFixed(6), longitude: lng.toFixed(6), data: kosong(), fotoUrl: '', jalan: '', dekat: [], mencari: false, alamatOtomatis: '', desaOtomatis: '' };
            this.points.push(point);
            const marker = window.Leaflet.marker([lat, lng], { icon: this.icon(point, this.points.length), title: this.labelOf(point.jenis), draggable: true }).addTo(this.map);
            marker.on('click', () => this.select(point.id));
            // Geser titik untuk membetulkan posisi; koordinat titik ikut berubah.
            marker.on('dragend', () => {
                const position = marker.getLatLng();
                const target = this.points.find((item) => item.id === point.id);
                if (target) {
                    Object.assign(target, { latitude: position.lat.toFixed(6), longitude: position.lng.toFixed(6) });
                    this.isiDariPeta(target.id);
                }
            });
            this.markers[point.id] = marker;
            this.isiDariPeta(point.id);
        },
        /** Nama jalan dan desa titik ini dari OpenStreetMap: ruas jalan titik selalu mengikuti peta; alamat dan desa mengisi data awal yang kosong, atau data titik bila jalannya lain. */
        async isiDariPeta(id) {
            let point = this.points.find((item) => item.id === id);
            if (!point) return;
            point.mencari = true;
            window.cariAsetDekat(point.latitude, point.longitude).then((list) => {
                const target = this.points.find((item) => item.id === id);
                if (target) target.dekat = list;
            });
            const hasil = await window.cariNamaJalan(point.latitude, point.longitude);
            point = this.points.find((item) => item.id === id);
            if (!point) return;
            point.mencari = false;
            point.jalan = hasil?.nama_jalan || '';
            this.terapkanOtomatis(point, 'alamat', hasil?.nama_jalan || '');
            this.terapkanOtomatis(point, 'desa_id', hasil?.desa_id ? String(hasil.desa_id) : '');
        },
        terapkanOtomatis(point, field, value) {
            const tandaTitik = field === 'alamat' ? 'alamatOtomatis' : 'desaOtomatis';
            // Isian titik yang diketik petugas tidak pernah ditimpa.
            const titikBolehDiubah = !point.data[field] || point.data[field] === point[tandaTitik];
            if (!value || !titikBolehDiubah) return;
            if (!String(this.form[field] ?? '').trim()) {
                this.form[field] = value;
                this.otomatis[field] = value;
                return;
            }
            const dataAwalOtomatis = String(this.form[field]) === this.otomatis[field];
            const nilai = dataAwalOtomatis && value !== String(this.form[field]) ? value : '';
            point.data[field] = nilai;
            point[tandaTitik] = nilai;
        },
        async setFoto(point, event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            this.fotoError = '';
            if (!file) return;
            if (!fotos.has(point.id) && fotos.size >= this.maxFoto) {
                this.fotoError = `Sudah ${this.maxFoto} foto. Simpan dulu titik yang ada, lalu lanjutkan di ruas yang sama.`;
                return;
            }
            this.fotoBusy = true;
            const kecil = await kecilkanFoto(file);
            this.fotoBusy = false;
            if (kecil.size > 2 * 1024 * 1024) {
                this.fotoError = 'Foto terlalu besar: maksimal 2 MB (JPG, PNG, atau WEBP).';
                return;
            }
            this.clearFoto(point);
            fotos.set(point.id, kecil);
            point.fotoUrl = URL.createObjectURL(kecil);
        },
        clearFoto(point) {
            if (point.fotoUrl) URL.revokeObjectURL(point.fotoUrl);
            fotos.delete(point.id);
            point.fotoUrl = '';
        },
        select(id) {
            this.selectedId = id;
            this.$nextTick(() => this.$refs.editor?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
        },
        remove(id) {
            const point = this.points.find((item) => item.id === id);
            if (point) this.clearFoto(point);
            this.markers[id]?.remove();
            delete this.markers[id];
            this.points = this.points.filter((point) => point.id !== id);
            if (this.selectedId === id) this.selectedId = null;
            this.refreshIcons();
        },
        undo() { if (this.points.length) this.remove(this.points[this.points.length - 1].id); },
        // Nomor di peta mengikuti urutan daftar; titik yang sedang diubah diberi cincin.
        refreshIcons() { this.points.forEach((point, index) => this.markers[point.id]?.setIcon(this.icon(point, index + 1))); },
        icon(point, number) {
            const selected = point.id === this.selectedId ? ' ruas-badge--selected' : '';
            return window.Leaflet.divIcon({ className: '', iconSize: [28, 28], iconAnchor: [14, 14], html: `<span class="ruas-badge ruas-badge--map ruas-badge--${point.jenis}${selected}">${number}</span>` });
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
            if (!this.points.length) return { titik: 'Tandai minimal satu titik aset di peta.' };
            const missing = [['desa_id', 'desa'], ['alamat', 'alamat']];
            for (const [index, point] of this.points.entries()) {
                const data = this.effective(point);
                const empty = missing.filter(([key]) => !String(data[key] ?? '').trim()).map(([, label]) => label);
                if (empty.length) {
                    return { titik: `Titik ${index + 1}: ${empty.join(', ')} belum diisi. Isi di data awal atau di data titik itu.` };
                }
                if (this.jenisAset.find((item) => item.key === point.jenis)?.wajibKategori && !point.kategori) {
                    return { titik: `Titik ${index + 1}: jenis ${this.labelOf(point.jenis)} belum dipilih lengkap.` };
                }
            }
            return null;
        },
        async submit() {
            this.error = '';
            this.fieldErrors = this.clientErrors() || {};
            if (Object.keys(this.fieldErrors).length) {
                this.error = this.fieldErrors.titik || 'Lengkapi data yang ditandai sebelum menyimpan.';
                return;
            }
            this.saving = true;
            const filled = (object) => Object.fromEntries(Object.entries(object).filter(([, value]) => value !== '' && value !== null));
            // Multipart agar foto per titik ikut terkirim: titik[0][alamat], titik[0][foto], dan seterusnya.
            const body = new FormData();
            Object.entries(filled(this.form)).forEach(([key, value]) => body.append(key, value));
            this.points.forEach((point, index) => {
                const fields = { jenis: point.jenis, kategori: point.kategori, latitude: point.latitude, longitude: point.longitude, ruas_jalan: point.jalan, ...filled(point.data) };
                Object.entries(filled(fields)).forEach(([key, value]) => body.append(`titik[${index}][${key}]`, value));
                if (fotos.has(point.id)) body.append(`titik[${index}][foto]`, fotos.get(point.id));
            });
            try {
                const response = await window.axios.post('/assets/ruas-jalan', body);
                try { sessionStorage.setItem('asset-batch-notice', response.data.message); } catch (e) { /* pesan umum dipakai bila penyimpanan diblokir */ }
                window.location.href = `${this.jenisAset.find((item) => item.key === this.points[0].jenis).url}?success=batch`;
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                // Kesalahan per titik disebut nomornya agar mudah dicari di daftar.
                const pointErrors = Object.entries(errors).filter(([key]) => key.startsWith('titik.')).map(([key, value]) => {
                    const message = value[0];
                    return /titik \d+/i.test(message) ? message : `Titik ${Number(key.split('.')[1]) + 1}: ${message}`;
                });
                this.error = pointErrors.length ? pointErrors.join(' ') : (e.response?.data?.message || 'Gagal menyimpan. Periksa koneksi lalu coba lagi.');
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
