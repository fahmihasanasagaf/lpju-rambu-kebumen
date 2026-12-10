@extends('layouts.app')
@section('title', "Data {$jenis['label']}")
@section('page-title', "Data {$jenis['label']}")
@section('content')
{{-- Dipakai LPJU dan APIL: $jenis berisi key, label, dan nama dari controller Web. --}}
<div x-data="lpjuIndex(@js($jenis))" x-init="init()" x-cloak>
    <x-page-header eyebrow="Inventaris {{ $jenis['nama'] }}" title="Data {{ $jenis['label'] }}">
        <x-asset-type-select :current="$jenis['key']" />
        <a href="{{ route('assets.import.create') }}" class="action-button">Import Excel</a>
        <a href="{{ route('assets.ambil-titik', ['jenis' => $jenis['key']]) }}" class="action-button">Ambil titik</a>
        <a href="{{ route('assets.ruas-jalan.create', ['jenis' => $jenis['key']]) }}" class="action-button">+ Per ruas jalan</a>
        <a href="{{ route("assets.{$jenis['key']}.create") }}" class="action-button-primary">+ Tambah {{ $jenis['label'] }}</a>
    </x-page-header>

    <x-alert type="success" message="notice" class="mb-4" />

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <div>
                <label for="search" class="field-label">Cari alamat, kecamatan, atau kode</label>
                <input id="search" x-model="search" type="search" class="field-input" placeholder="{{ $jenis['label'] }}-0001 atau nama jalan">
            </div>
            <div>
                <label for="status-filter" class="field-label">Status</label>
                <select id="status-filter" x-model="filters.status" class="field-input">
                    <option value="">Semua status</option>
                    <option value="baik">Baik</option>
                    <option value="rusak">Rusak</option>
                    <option value="perbaikan">Perbaikan</option>
                </select>
            </div>
            <div>
                <label for="year-filter" class="field-label">Tahun anggaran</label>
                <select id="year-filter" x-model="filters.year" class="field-input">
                    <option value="">Semua tahun</option>
                    <template x-for="year in years" :key="year"><option :value="String(year)" x-text="year"></option></template>
                </select>
            </div>
            <div>
                <label for="point-filter" class="field-label">Titik di peta</label>
                <select id="point-filter" x-model="filters.titik" class="field-input">
                    <option value="">Semua</option>
                    <option value="kosong">Belum ada titik</option>
                    <option value="ada">Sudah ada titik</option>
                </select>
            </div>
            <x-kewenangan-select id="kewenangan-filter" model="filters.kewenangan" kosong="Semua kewenangan" :belum-diisi="true" />
        </div>
    </section>

    <x-alert message="error" class="mt-5"> <button @click="load()" class="font-semibold underline">Coba lagi</button></x-alert>

    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
                <h3 class="font-semibold text-navy-900">Daftar aset</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="rangeLabel"></p>
            </div>
            <span x-show="loading" class="text-xs text-slate-500">Memuat...</span>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full min-w-[960px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3">Lokasi</th><th class="px-5 py-3">Kecamatan</th><th class="px-5 py-3">Kewenangan</th><th class="px-5 py-3">Tahun</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="item in assets" :key="item.id">
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-navy-900" x-text="code(item)"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.{{ \App\Models\KategoriAset::KOLOM[$jenis['key']] }} || '-'"></td>
                            <td class="max-w-xs px-5 py-4 text-slate-600"><span x-text="item.alamat || '-'"></span><p x-show="item.ruas_jalan" class="mt-0.5 text-xs text-slate-500" x-text="item.ruas_jalan"></p></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.desa?.kecamatan?.kecamatan || item.desa?.kec_dtks || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="@js(config('aset.kewenangan'))[item.kewenangan] || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.tahun_anggaran || '-'"></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="statusClass(item.status)" x-text="item.status || '-'"></span></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a :href="`/assets/${jenis.key}/${item.id}`" class="action-link">Detail</a>
                                    <a :href="`/assets/${jenis.key}/${item.id}/edit`" class="action-link">Edit</a>
                                    <button x-show="$store.auth.role === 'admin'" @click="remove(item)" class="action-link text-red-600">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="!loading && !error && !assets.length" class="px-5 py-16 text-center text-sm text-slate-500">Tidak ada data {{ $jenis['label'] }} yang sesuai.</p>
        <x-pagination />
    </section>
</div>
<script>
function lpjuIndex(jenis) {
    return {
        jenis,
        assets: [], loading: true, error: '', search: '', filters: { status: '', year: '', titik: '', kewenangan: '' },
        notice: ({ created: `${jenis.label} berhasil ditambahkan.`, updated: `${jenis.label} berhasil diperbarui.`, batch: window.takeBatchNotice?.() })[new URLSearchParams(location.search).get('success')] || '',
        page: 1, perPage: 15, total: 0, lastPage: 1, current: 1, yearOptions: [], debounce: null,
        get years() {
            const fromPage = this.assets.map((asset) => asset.tahun_anggaran).filter(Boolean);
            return [...new Set([...this.yearOptions, ...fromPage])].sort((a, b) => b - a);
        },
        get rangeLabel() {
            if (!this.total) return 'Tidak ada aset';
            const from = (this.current - 1) * this.perPage + 1;
            const to = Math.min(this.current * this.perPage, this.total);
            return `Menampilkan ${from}–${to} dari ${this.total} aset`;
        },
        async init() {
            await Promise.all([this.load(), this.loadYears()]);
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
        async loadYears() {
            try {
                const response = await window.axios.get(`/assets/${jenis.key}/data`, { params: { distinct: 'tahun_anggaran' } });
                this.yearOptions = Array.isArray(response.data?.data) ? response.data.data : [];
            } catch {
                this.yearOptions = [];
            }
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get(`/assets/${jenis.key}/data`, { params: {
                    page: this.page,
                    per_page: this.perPage,
                    search: this.search || undefined,
                    status: this.filters.status || undefined,
                    tahun_anggaran: this.filters.year || undefined,
                    titik: this.filters.titik || undefined,
                    kewenangan: this.filters.kewenangan || undefined,
                } });
                const body = response.data;
                this.assets = Array.isArray(body?.data) ? body.data : (Array.isArray(body) ? body : []);
                this.total = Number(body?.total ?? this.assets.length);
                this.lastPage = Number(body?.last_page ?? 1);
                this.current = Number(body?.current_page ?? this.page);
                if (this.current !== this.page) this.page = this.current;
                // Halaman terakhir kosong setelah aset dihapus: mundur ke halaman yang masih berisi.
                if (!this.assets.length && this.page > 1) {
                    this.page = this.lastPage;
                    await this.load();
                }
            } catch (e) {
                this.error = e.response?.data?.message || `Gagal memuat data ${jenis.label}.`;
            } finally {
                this.loading = false;
            }
        },
        code(x) { return `${jenis.label}-${String(x.id).padStart(4, '0')}`; },
        statusClass(status) { return status === 'baik' ? 'bg-teal-100 text-teal-800' : status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; },
        async remove(item) {
            if (!confirm(`Hapus ${this.code(item)}?`)) return;
            try {
                await window.axios.delete(`/assets/${jenis.key}/${item.id}`);
                this.notice = `${jenis.label} berhasil dihapus.`;
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message || `Gagal menghapus ${jenis.label}.`;
            }
        },
    };
}
</script>
@endsection
