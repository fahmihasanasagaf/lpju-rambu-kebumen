@extends('layouts.app')
@section('title', 'Ambil Titik Aset')
@section('page-title', 'Ambil titik')
@section('content')
{{--
    Dipakai di HP saat menyusuri jalan: pilih desa, berdiri di dekat tiang, lalu tekan "Simpan lokasi saya" pada aset itu.
    Hanya aset yang belum punya koordinat yang tampil.
--}}
<div x-data="ambilTitik(@js($jenis), @js($desaId), @js($desaOptions), @js($aset))" x-cloak>
    <x-page-header eyebrow="Lengkapi koordinat di lapangan" title="Ambil titik">
        <a href="{{ route("assets.{$jenis}.index") }}" class="action-button">Kembali ke daftar</a>
    </x-page-header>

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-[12rem_minmax(0,1fr)]">
            <div>
                <label for="ambil-jenis" class="field-label">Jenis aset</label>
                <select id="ambil-jenis" class="field-input" x-model="jenis" @change="buka()">
                    @foreach (config('aset.label') as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-searchable-select id="ambil-desa" label="Desa (jumlah yang belum ada titik)" model="desaId" options="desaOptions" placeholder="Cari desa..." :clearable="false" />
        </div>
        <p class="mt-3 text-xs text-slate-500">Berdiri di dekat tiang, nyalakan GPS HP, lalu tekan <strong>Simpan lokasi saya</strong> pada aset yang sesuai. Cocokkan dengan kode stiker atau alamatnya.</p>
    </section>

    <p x-show="!desaOptions.length" class="mt-5 rounded-2xl border border-border bg-white px-5 py-12 text-center text-sm text-slate-500">Semua aset jenis ini sudah punya titik.</p>
    <p x-show="desaOptions.length && !desaId" class="mt-5 rounded-2xl border border-border bg-white px-5 py-12 text-center text-sm text-slate-500">Pilih desa dulu untuk melihat aset yang belum ada titiknya.</p>

    <section x-show="desaId" class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
            <div>
                <h3 class="font-semibold text-navy-900">Belum ada titik</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="`${tersimpan} dari ${aset.length} sudah disimpan`"></p>
            </div>
            <input x-model="cari" type="search" class="field-input w-full sm:w-64" placeholder="Cari alamat atau kode..." aria-label="Cari alamat atau kode">
        </div>
        <ul class="divide-y divide-border">
            <template x-for="item in tampil" :key="item.id">
                <li class="flex flex-wrap items-center gap-3 px-5 py-4" :class="item.tersimpan && 'bg-teal-50'">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-navy-900"><span x-text="item.kode"></span><span x-show="item.kategori" class="font-normal text-slate-500" x-text="` · ${item.kategori}`"></span></p>
                        <p class="text-sm text-slate-600" x-text="item.alamat || '-'"></p>
                        <p x-show="item.pesan" class="mt-1 text-xs" :class="item.tersimpan ? 'text-teal-700' : 'text-red-600'" x-text="item.pesan"></p>
                    </div>
                    <button type="button" @click="simpan(item)" :disabled="item.sibuk" class="min-h-11 rounded-lg px-4 text-sm font-semibold disabled:opacity-60" :class="item.tersimpan ? 'border border-border bg-white text-slate-700' : 'bg-navy-900 text-white'" x-text="item.sibuk ? 'Mengambil lokasi...' : (item.tersimpan ? 'Ambil ulang' : 'Simpan lokasi saya')"></button>
                </li>
            </template>
        </ul>
        <p x-show="desaId && !tampil.length" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada aset yang cocok.</p>
    </section>
</div>
<script>
function ambilTitik(jenis, desaId, desaOptions, aset) {
    /** GPS di luar ruangan biasanya di bawah 20 m; lebih dari ini kemungkinan lokasi belum terkunci. */
    const AKURASI_WAJAR = 50;
    const posisi = () => new Promise((resolve, reject) => navigator.geolocation
        ? navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 })
        : reject(new Error('Browser tidak mendukung lokasi.')));

    return {
        jenis, desaId, desaOptions, cari: '',
        aset: aset.map((item) => ({ ...item, tersimpan: false, sibuk: false, pesan: '' })),
        init() {
            this.$watch('desaId', (value) => { if (value) this.buka(); });
        },
        get tersimpan() { return this.aset.filter((item) => item.tersimpan).length; },
        get tampil() {
            const kata = this.cari.trim().toLowerCase();
            return kata ? this.aset.filter((item) => `${item.kode} ${item.alamat}`.toLowerCase().includes(kata)) : this.aset;
        },
        buka() {
            const params = new URLSearchParams({ jenis: this.jenis });
            if (this.desaId && this.jenis === jenis) params.set('desa_id', this.desaId);
            window.location.href = `?${params}`;
        },
        async simpan(item) {
            item.sibuk = true;
            item.pesan = '';
            try {
                const { coords } = await posisi();
                const akurasi = Math.round(coords.accuracy);
                if (akurasi > AKURASI_WAJAR && !confirm(`Akurasi GPS masih ±${akurasi} m. Tetap simpan? Pilih Batal untuk menunggu sebentar lalu coba lagi.`)) {
                    item.pesan = `Belum disimpan: akurasi GPS ±${akurasi} m.`;
                    return;
                }
                await window.axios.patch(`/assets/ambil-titik/${jenis}/${item.id}`, { latitude: coords.latitude.toFixed(7), longitude: coords.longitude.toFixed(7) });
                item.tersimpan = true;
                item.pesan = `Tersimpan (akurasi ±${akurasi} m).`;
            } catch (e) {
                item.pesan = e.response?.data?.message || (e.code === 1 ? 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser.' : 'Lokasi tidak didapat. Pastikan GPS menyala lalu coba lagi.');
            } finally {
                item.sibuk = false;
            }
        },
    };
}
</script>
@endsection
