@extends('layouts.app')
@section('title', 'Aduan')
@section('page-title', 'Aduan masyarakat')
@section('content')
<div x-data="complaintIndex()" x-init="init()" x-cloak>
    <x-page-header eyebrow="Pantau laporan masyarakat" title="Daftar Aduan">
        <x-button variant="primary" href="{{ route('complaints.create') }}">+ Kirim aduan</x-button>
    </x-page-header>

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <input x-model="search" class="field-input" placeholder="Cari kode, alamat, deskripsi" aria-label="Cari aduan">
            <select x-model="filters.type" class="field-input" aria-label="Jenis aset"><option value="">Semua aset</option><option value="lpju">LPJU</option><option value="rambu">Rambu</option><option value="apil">APIL</option></select>
            <select x-model="filters.status" class="field-input" aria-label="Status aduan"><option value="">Semua status</option><option value="baru">Baru</option><option value="dikonfirmasi">Dikonfirmasi</option><option value="diproses">Diproses</option><option value="selesai">Selesai</option><option value="ditolak">Ditolak</option></select>
            <input x-model="filters.from" type="date" class="field-input" aria-label="Dari tanggal">
        </div>
    </section>

    <x-alert message="error" class="mt-5" />

    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="border-b border-border px-5 py-4">
            <h3 class="font-semibold text-navy-900">Laporan masuk</h3>
            <p class="mt-1 text-xs text-slate-500" x-text="loading ? 'Memuat aduan...' : rangeLabel"></p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full min-w-[800px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Aset</th><th class="px-5 py-3">Lokasi</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="item in items" :key="item.id">
                        <tr>
                            <td class="px-5 py-4 font-semibold text-navy-900" x-text="code(item)"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="type(item)"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.alamat_kejadian || item.aset?.alamat || '-'"></td>
                            <td class="px-5 py-4 text-slate-600" x-text="item.tanggal_aduan || '-'"></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="statusClass(item.status_aduan)" x-text="item.status_aduan"></span></td>
                            <td class="px-5 py-4 text-right"><x-button variant="link" ::href="`{{ url('/complaints') }}/${item.id}`">Detail</x-button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p x-show="!loading && !items.length" class="px-5 py-16 text-center text-sm text-slate-500">Belum ada aduan yang sesuai.</p>
        <x-pagination />
    </section>
</div>
<script>
function complaintIndex() {
    return {
        items: [], loading: true, error: '', search: '', filters: { type: '', status: '', from: '' },
        page: 1, perPage: 15, total: 0, lastPage: 1, debounce: null,
        get rangeLabel() {
            if (!this.total) return 'Tidak ada aduan';
            const from = (this.page - 1) * this.perPage + 1;
            return `Menampilkan ${from}–${Math.min(this.page * this.perPage, this.total)} dari ${this.total} aduan`;
        },
        async init() {
            this.$watch('search', () => { clearTimeout(this.debounce); this.debounce = setTimeout(() => this.goto(1, true), 300); });
            this.$watch('filters', () => this.goto(1, true), { deep: true });
            await this.load();
        },
        goto(page, force = false) {
            if (!force && (page < 1 || page > this.lastPage || page === this.page)) return;
            this.page = page;
            return this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get('/complaints/data', { params: {
                    page: this.page,
                    per_page: this.perPage,
                    search: this.search.trim() || undefined,
                    jenis_aset: this.filters.type || undefined,
                    status_aduan: this.filters.status || undefined,
                    from: this.filters.from || undefined,
                } });
                const body = response.data;
                this.items = Array.isArray(body?.data) ? body.data : [];
                this.total = Number(body?.total ?? this.items.length);
                this.lastPage = Number(body?.last_page ?? 1);
                this.page = Number(body?.current_page ?? this.page);
            } catch (e) {
                this.error = e.response?.data?.message || 'Gagal memuat aduan.';
            } finally {
                this.loading = false;
            }
        },
        code(x) { return `ADUAN-${String(x.id).padStart(6, '0')}`; },
        type(x) { return { Lpju: 'LPJU', Rambu: 'Rambu', Apil: 'APIL' }[String(x.aset_type || '').split('\\').pop()] || '-'; },
        statusClass(status) { return ({ baru: 'bg-red-100 text-red-800', dikonfirmasi: 'bg-orange-100 text-orange-800', diproses: 'bg-yellow-100 text-yellow-800', selesai: 'bg-teal-100 text-teal-800', ditolak: 'bg-slate-200 text-slate-700' })[status] || 'bg-slate-100 text-slate-700'; },
    };
}
</script>
@endsection
