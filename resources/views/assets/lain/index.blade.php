@extends('layouts.app')
@section('title', "Data {$jenisAset->nama}")
@section('page-title', "Data {$jenisAset->nama}")
@section('content')
{{-- Jenis aset tambahan dari Master data: daftar berhalaman, tanpa detail QR/aduan. --}}
<div x-data="asetLainIndex(@js(['id' => $jenisAset->id, 'nama' => $jenisAset->nama]))" x-init="init()" x-cloak>
    <x-page-header eyebrow="Jenis aset tambahan" title="Data {{ $jenisAset->nama }}">
        <x-asset-type-select :current="'lain-'.$jenisAset->id" />
        <a href="{{ route('assets.ruas-jalan.create', ['jenis' => 'lain-'.$jenisAset->id]) }}" class="action-button">+ Per ruas jalan</a>
        <a href="{{ route('assets.lain.create', $jenisAset) }}" class="action-button-primary">+ Tambah {{ $jenisAset->nama }}</a>
    </x-page-header>

    <x-alert type="success" message="notice" class="mb-4" />

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="search" class="field-label">Cari alamat, desa, atau kecamatan</label>
                <input id="search" x-model="search" type="search" class="field-input" placeholder="Nama jalan atau desa">
            </div>
            <div>
                <label for="status-filter" class="field-label">Status</label>
                <select id="status-filter" x-model="status" class="field-input">
                    <option value="">Semua status</option>
                    <option value="baik">Baik</option>
                    <option value="rusak">Rusak</option>
                    <option value="perbaikan">Perbaikan</option>
                </select>
            </div>
            <div>
                <label for="point-filter" class="field-label">Titik di peta</label>
                <select id="point-filter" x-model="titik" class="field-input">
                    <option value="">Semua</option>
                    <option value="kosong">Belum ada titik</option>
                    <option value="ada">Sudah ada titik</option>
                </select>
            </div>
            <x-kewenangan-select id="kewenangan-filter" model="kewenangan" kosong="Semua kewenangan" :belum-diisi="true" />
        </div>
    </section>

    <x-alert message="error" class="mt-5" />

    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
                <h3 class="font-semibold text-navy-900">Daftar aset</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="total ? `${total} aset` : 'Tidak ada aset'"></p>
            </div>
            <span x-show="loading" class="text-xs text-slate-500">Memuat...</span>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full min-w-[860px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Lokasi</th><th class="px-5 py-3">Desa</th><th class="px-5 py-3">Kecamatan</th><th class="px-5 py-3">Kewenangan</th><th class="px-5 py-3">Tahun</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="item in assets" :key="item.id">
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-navy-900" x-text="item.kode"></td>
                            <td class="max-w-xs px-5 py-4 text-slate-600"><span x-text="item.alamat || '-'"></span><p x-show="item.ruas_jalan" class="mt-0.5 text-xs text-slate-500" x-text="item.ruas_jalan"></p></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.desa?.desa || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.desa?.kecamatan?.kecamatan || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="@js(config('aset.kewenangan'))[item.kewenangan] || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.tahun_anggaran || '-'"></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="item.status === 'baik' ? 'bg-teal-100 text-teal-800' : item.status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'" x-text="item.status"></span></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a :href="`/assets/lain/${jenis.id}/${item.id}/edit`" class="action-link">Edit</a>
                                    <button x-show="$store.auth.role === 'admin'" @click="remove(item)" class="action-link text-red-600">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="!loading && !error && !assets.length" class="px-5 py-16 text-center text-sm text-slate-500">Belum ada data {{ $jenisAset->nama }} yang sesuai.</p>
        <x-pagination />
    </section>
</div>
<script>
function asetLainIndex(jenis) {
    return {
        jenis,
        assets: [], loading: true, error: '', search: '', status: '', titik: '', kewenangan: '', debounce: null,
        notice: ({ created: `${jenis.nama} berhasil ditambahkan.`, updated: `${jenis.nama} berhasil diperbarui.`, batch: window.takeBatchNotice?.() })[new URLSearchParams(location.search).get('success')] || '',
        page: 1, lastPage: 1, total: 0,
        async init() {
            await this.load();
            this.$watch('search', () => { clearTimeout(this.debounce); this.debounce = setTimeout(() => { this.page = 1; this.load(); }, 300); });
            ['status', 'titik', 'kewenangan'].forEach((filter) => this.$watch(filter, () => { this.page = 1; this.load(); }));
        },
        goto(page) {
            if (page < 1 || page > this.lastPage || page === this.page) return;
            this.page = page;
            this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const { data } = await window.axios.get(`/assets/lain/${jenis.id}/data`, { params: { page: this.page, search: this.search || undefined, status: this.status || undefined, titik: this.titik || undefined, kewenangan: this.kewenangan || undefined } });
                this.assets = data.data || [];
                this.total = Number(data.total || 0);
                this.lastPage = Number(data.last_page || 1);
                if (!this.assets.length && this.page > 1) { this.page = this.lastPage; await this.load(); }
            } catch (e) {
                this.error = e.response?.data?.message || 'Data gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },
        async remove(item) {
            if (!confirm(`Hapus ${item.kode}?`)) return;
            try {
                const { data } = await window.axios.delete(`/assets/lain/${jenis.id}/${item.id}`);
                this.notice = data.message;
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal menghapus aset.';
            }
        },
    };
}
</script>
@endsection
