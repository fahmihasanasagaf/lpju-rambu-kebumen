@extends('layouts.app')
@section('title', 'Data Aset')
@section('page-title', 'Data Aset')
@section('content')
{{-- Semua jenis aset dalam satu daftar; tab jenis aset membuka daftar khusus jenis itu. --}}
@php($menu = 'absolute z-40 mt-2 w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-border bg-white py-1 shadow-lg')
@php($menuItem = 'block w-full px-4 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50 disabled:opacity-60')
<div x-data="assetIndex()" x-init="init()" x-cloak>
    <x-page-header eyebrow="Cari, tambah, dan perbaiki data aset di sini" title="Data Aset">
        <div x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape="buka = false" class="relative">
            <x-button @click="buka = !buka" ::aria-expanded="buka.toString()" ::disabled="mengunduh" class="bg-white disabled:opacity-60"><span x-text="mengunduh ? 'Menyiapkan Excel...' : 'Excel & stiker QR ▾'">Excel &amp; stiker QR ▾</span></x-button>
            <div x-show="buka" x-transition @click="buka = false" class="{{ $menu }} left-0 sm:left-auto sm:right-0">
                <button type="button" @click="unduhExcel()" :disabled="!total" class="{{ $menuItem }}">Unduh data ke Excel</button>
                <a href="{{ route('assets.import.create') }}" class="{{ $menuItem }}">Import dari Excel</a>
                <a :href="`{{ route('assets.stiker') }}?${new URLSearchParams(Object.entries(filterAktif()).filter(([, value]) => value))}`" target="_blank" class="{{ $menuItem }}">Cetak stiker QR</a>
            </div>
        </div>
        <x-button href="{{ route('assets.ambil-titik') }}" class="bg-white">Ambil titik</x-button>
        <x-button href="{{ route('assets.ruas-jalan.create') }}" class="bg-white">+ Per ruas jalan</x-button>
        <div x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape="buka = false" class="relative">
            <x-button variant="primary" @click="buka = !buka" ::aria-expanded="buka.toString()">+ Tambah aset ▾</x-button>
            <div x-show="buka" x-transition class="{{ $menu }} right-0">
                @foreach ($tambah as $pilihan)
                    <a href="{{ $pilihan['url'] }}" class="{{ $menuItem }}">{{ $pilihan['label'] }}</a>
                @endforeach
            </div>
        </div>
    </x-page-header>

    <x-asset-type-select current="semua" />

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="lg:flex-1">
                <label for="search" class="field-label">Cari aset</label>
                <input id="search" x-model="search" type="search" class="field-input" placeholder="Ketik kode, alamat, ruas jalan, desa, atau kecamatan">
            </div>
            <div class="lg:w-48">
                <label for="status-filter" class="field-label">Status</label>
                <select id="status-filter" x-model="filters.status" class="field-input">
                    <option value="">Semua status</option>
                    <option value="baik">Baik</option>
                    <option value="rusak">Rusak</option>
                    <option value="perbaikan">Perbaikan</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button @click="panel = panel === 'filter' ? '' : 'filter'" ::aria-expanded="(panel === 'filter').toString()" class="min-h-11" ::class="panel === 'filter' && 'bg-slate-100'"><span x-text="jumlahFilterLain ? `Filter lain (${jumlahFilterLain})` : 'Filter lain'">Filter lain</span></x-button>
                @if (auth()->user()?->role === 'admin')
                    <x-button @click="panel = panel === 'kewenangan' ? '' : 'kewenangan'" ::aria-expanded="(panel === 'kewenangan').toString()" class="min-h-11" ::class="panel === 'kewenangan' && 'bg-slate-100'">Atur kewenangan</x-button>
                @endif
                <x-button variant="link" x-show="adaFilter" @click="hapusFilter()" class="min-h-11">Hapus filter</x-button>
            </div>
        </div>
        <div x-show="panel === 'filter'" class="mt-4 grid grid-cols-1 gap-3 border-t border-border pt-4 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="point-filter" class="field-label">Titik di peta</label>
                <select id="point-filter" x-model="filters.titik" class="field-input">
                    <option value="">Semua</option>
                    <option value="kosong">Belum ada titik</option>
                    <option value="ada">Sudah ada titik</option>
                </select>
            </div>
            <x-kewenangan-select id="kewenangan-filter" model="filters.kewenangan" kosong="Semua kewenangan" :belum-diisi="true" />
            <div>
                <label for="ruas-filter" class="field-label">Ruas jalan</label>
                <select id="ruas-filter" x-model="filters.ruas" class="field-input">
                    <option value="">Semua</option>
                    <option value="kosong">Belum diisi</option>
                    <option value="ada">Sudah diisi</option>
                </select>
            </div>
            <div>
                <label for="foto-filter" class="field-label">Foto</label>
                <select id="foto-filter" x-model="filters.foto" class="field-input">
                    <option value="">Semua</option>
                    <option value="kosong">Belum ada foto</option>
                </select>
            </div>
        </div>
        @if (auth()->user()?->role === 'admin')
            {{-- Isi kewenangan banyak aset sekaligus: saring dulu (misalnya cari nama ruas jalan), lalu terapkan ke semua hasilnya. --}}
            <div x-show="panel === 'kewenangan'" class="mt-4 border-t border-border pt-4">
                <p class="text-sm text-slate-600">Cari atau saring dulu asetnya, lalu pilih kewenangan. Semua aset yang tampil di daftar akan ikut berubah.</p>
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <x-kewenangan-select id="kewenangan-baru" model="kewenanganBaru" kosong="Pilih kewenangan" class="w-full sm:w-56" />
                    <x-button @click="aturKewenangan()" ::disabled="!kewenanganBaru || !total || mengatur" class="min-h-11 disabled:opacity-60" x-text="mengatur ? 'Menyimpan...' : `Terapkan ke ${total.toLocaleString('id-ID')} aset`"></x-button>
                </div>
            </div>
        @endif
    </section>

    <x-alert type="success" message="notice" class="mt-5" />

    <x-alert message="error" class="mt-5"> <button @click="load()" class="font-semibold underline">Coba lagi</button></x-alert>

    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
                <h3 class="font-semibold text-navy-900">Daftar aset</h3>
                <p class="mt-1 text-sm text-slate-500" x-text="rangeLabel"></p>
            </div>
            <span x-show="loading" class="text-xs text-slate-500">Memuat...</span>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full min-w-[1000px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Jenis aset</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Lokasi</th><th class="px-5 py-3">Kecamatan</th><th class="px-5 py-3">Kewenangan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="item in assets" :key="`${item.jenis}-${item.kode}`">
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-navy-900" x-text="item.kode"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.jenis_label"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.kategori || '-'"></td>
                            <td class="max-w-xs px-5 py-4 text-slate-600"><span x-text="item.alamat || '-'"></span><p x-show="item.ruas_jalan" class="mt-0.5 text-xs text-slate-500" x-text="item.ruas_jalan"></p></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.kecamatan || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="@js(config('aset.kewenangan'))[item.kewenangan] || '-'"></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize" :class="item.status === 'baik' ? 'bg-teal-100 text-teal-800' : item.status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'" x-text="item.status || '-'"></span></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <x-button icon="detail" x-show="item.detail_url" ::href="item.detail_url">Detail</x-button>
                                    <x-button icon="edit" ::href="item.edit_url">Edit</x-button>
                                    <x-button icon="hapus" x-show="$store.auth.role === 'admin'" @click="remove(item)">Hapus</x-button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="!loading && !error && !assets.length" class="px-5 py-16 text-center text-sm text-slate-500">Tidak ada aset yang sesuai.</p>
        <x-pagination />
    </section>
</div>
<script>
function assetIndex() {
    return {
        assets: [], loading: true, error: '', notice: '', panel: '', kewenanganBaru: '', mengatur: false, mengunduh: false, search: '', filters: { status: '', titik: '', kewenangan: '', ruas: '', foto: '' },
        page: 1, perPage: 15, total: 0, lastPage: 1, debounce: null,
        get rangeLabel() {
            if (!this.total) return 'Tidak ada aset';
            const from = (this.page - 1) * this.perPage + 1;
            return `Menampilkan ${from}–${Math.min(this.page * this.perPage, this.total)} dari ${this.total.toLocaleString('id-ID')} aset`;
        },
        /** Filter di panel "Filter lain" yang sedang dipakai (status punya kolom sendiri). */
        get jumlahFilterLain() { return ['titik', 'kewenangan', 'ruas', 'foto'].filter((key) => this.filters[key]).length; },
        get adaFilter() { return Boolean(this.search || this.filters.status || this.jumlahFilterLain); },
        hapusFilter() {
            this.search = '';
            Object.keys(this.filters).forEach((key) => { this.filters[key] = ''; });
        },
        async init() {
            // Tautan dari kartu kelengkapan data di dashboard membawa filter lewat alamat, misalnya /assets?titik=kosong.
            const query = new URLSearchParams(location.search);
            this.search = query.get('search') || '';
            Object.keys(this.filters).forEach((key) => { this.filters[key] = query.get(key) || ''; });
            if (this.jumlahFilterLain) this.panel = 'filter';
            await this.load();
            this.$watch('search', () => {
                clearTimeout(this.debounce);
                this.debounce = setTimeout(() => { this.page = 1; this.load(); }, 300);
            });
            this.$watch('filters', () => { this.page = 1; this.load(); }, { deep: true });
        },
        goto(page) {
            if (page < 1 || page > this.lastPage || page === this.page) return;
            this.page = page;
            this.load();
        },
        filterAktif() {
            return { search: this.search || undefined, ...Object.fromEntries(Object.entries(this.filters).map(([key, value]) => [key, value || undefined])) };
        },
        /** Aset hasil filter ke Excel (kolom sama dengan template import, ditambah Kode): perbaiki di Excel lalu unggah lewat Import Excel. */
        async unduhExcel() {
            this.mengunduh = true;
            this.error = '';
            try {
                const { data } = await window.axios.get('/assets/ekspor', { params: this.filterAktif() });
                const rows = [data.kolom.map((value) => ({ value, style: 'header' })), ...data.data.map((row) => data.kolom.map((kolom) => row[kolom] ?? ''))];
                const widths = data.kolom.map((kolom) => ({ Kode: 12, Alamat: 40, 'Ruas jalan': 28, Desa: 20, Kecamatan: 18 })[kolom] || 16);
                const blob = new Blob([window.buildXlsx({ sheetName: 'Data aset', rows, widths })], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = `data-aset-${new Date().toISOString().slice(0, 10)}.xlsx`;
                link.click();
                URL.revokeObjectURL(url);
                if (data.data.length < this.total) this.notice = `${data.data.length} LPJU, rambu, dan APIL diunduh. Jenis aset tambahan belum ikut karena belum bisa diimport.`;
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal mengunduh Excel.';
            } finally {
                this.mengunduh = false;
            }
        },
        async remove(item) {
            if (!confirm(`Hapus ${item.kode}? Aset yang dihapus tidak bisa dikembalikan.`)) return;
            this.notice = '';
            this.error = '';
            try {
                await window.axios.delete(item.edit_url.replace(/\/edit$/, ''));
                this.notice = `${item.kode} berhasil dihapus.`;
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal menghapus aset.';
            }
        },
        async aturKewenangan() {
            const label = @js(config('aset.kewenangan'))[this.kewenanganBaru];
            if (!confirm(`Ubah kewenangan ${this.total.toLocaleString('id-ID')} aset hasil filter ini menjadi ${label}? Kewenangan lama aset-aset itu akan diganti.`)) return;
            this.mengatur = true;
            this.notice = '';
            this.error = '';
            try {
                const { data } = await window.axios.patch('/assets/kewenangan', { ...this.filterAktif(), kewenangan_baru: this.kewenanganBaru });
                this.notice = data.message;
                this.kewenanganBaru = '';
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal mengubah kewenangan.';
            } finally {
                this.mengatur = false;
            }
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const { data } = await window.axios.get('/assets/data', { params: { page: this.page, per_page: this.perPage, ...this.filterAktif() } });
                this.assets = data.data || [];
                this.total = Number(data.total || 0);
                this.lastPage = Number(data.last_page || 1);
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal memuat data aset.';
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endsection
