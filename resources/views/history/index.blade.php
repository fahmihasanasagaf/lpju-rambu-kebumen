@extends('layouts.app')
@section('title', 'Histori Perubahan')
@section('page-title', 'Histori perubahan')
@section('content')
<div x-data="historyIndex()" x-init="init()" x-cloak>
    <div class="mb-7"><p class="text-sm text-slate-600">Catatan perubahan status aset</p><h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">Histori perubahan</h2></div>
    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm"><div class="grid gap-3 md:grid-cols-3"><div><label class="field-label" for="history-search">Cari kode aset atau aduan</label><input id="history-search" x-model="search" type="search" class="field-input"></div><div><label class="field-label" for="history-type">Jenis aset</label><select id="history-type" x-model="filters.type" class="field-input"><option value="">Semua jenis</option><option value="lpju">LPJU</option><option value="rambu">Rambu</option><option value="aduan">Aduan</option></select></div><div><label class="field-label" for="history-status">Status baru</label><select id="history-status" x-model="filters.status" class="field-input"><option value="">Semua status</option><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="perbaikan">Perbaikan</option><option value="baru">Baru</option><option value="dikonfirmasi">Dikonfirmasi</option><option value="diproses">Diproses</option><option value="selesai">Selesai</option><option value="ditolak">Ditolak</option></select></div></div></section>
    <div x-show="error" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><span x-text="error"></span> <button @click="load()" class="font-semibold underline">Coba lagi</button></div>
    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm"><div class="border-b border-border px-5 py-4"><h3 class="font-semibold text-navy-900">Daftar perubahan</h3><p class="mt-1 text-xs text-slate-500" x-text="loading ? 'Memuat...' : rangeLabel"></p></div><div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-3">Aset</th><th class="px-5 py-3">Perubahan status</th><th class="px-5 py-3">Keterangan</th><th class="px-5 py-3">Petugas</th><th class="px-5 py-3">Tanggal</th></tr></thead><tbody class="divide-y divide-border"><template x-for="item in items" :key="`${item.source}-${item.id}`"><tr><td class="px-5 py-4"><p class="font-semibold text-navy-900" x-text="code(item)"></p><p class="text-xs text-slate-500" x-text="type(item)"></p></td><td class="px-5 py-4"><span x-text="`${item.status_lama || '-'} → ${item.status_baru}`"></span></td><td class="px-5 py-4 text-slate-600" x-text="item.keterangan || '-' "></td><td class="px-5 py-4 text-slate-600" x-text="item.pengubah?.name || '-' "></td><td class="px-5 py-4 text-slate-600" x-text="formatDate(item.tanggal || item.created_at)"></td></tr></template></tbody></table></div><div x-show="!loading && !error && !items.length" class="px-5 py-16 text-center text-sm text-slate-500">Belum ada histori perubahan.</div><div x-show="lastPage > 1" class="flex items-center justify-between gap-3 border-t border-border px-5 py-3"><button type="button" class="action-button" :disabled="page <= 1 || loading" @click="goto(page - 1)">Sebelumnya</button><span class="text-xs text-slate-500" x-text="`Halaman ${page} dari ${lastPage}`"></span><button type="button" class="action-button" :disabled="page >= lastPage || loading" @click="goto(page + 1)">Berikutnya</button></div></section>
</div>
<script>
function historyIndex() {
    return {
        items: [], loading: true, error: '', search: '', filters: { type: '', status: '' },
        page: 1, perPage: 25, total: 0, lastPage: 1, debounce: null,
        get rangeLabel() {
            if (!this.total) return 'Tidak ada perubahan';
            const from = (this.page - 1) * this.perPage + 1;
            return `Menampilkan ${from}–${from + this.items.length - 1} dari ${this.total} perubahan`;
        },
        async init() {
            await this.load();
            this.$watch('search', () => { clearTimeout(this.debounce); this.debounce = setTimeout(() => { this.page = 1; this.load(); }, 300); });
            this.$watch('filters', () => { this.page = 1; this.load(); }, { deep: true });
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
                const { data } = await window.axios.get('/api/histori', { params: {
                    page: this.page, per_page: this.perPage, search: this.search.trim() || undefined,
                    source: this.filters.type || undefined, status_baru: this.filters.status || undefined,
                } });
                this.items = Array.isArray(data?.data) ? data.data : [];
                this.total = Number(data?.total ?? 0);
                this.lastPage = Math.max(Number(data?.last_page ?? 1), 1);
                this.page = Number(data?.current_page ?? this.page);
            } catch (e) {
                this.error = e.response?.status === 401 ? 'Sesi login tidak ditemukan.' : e.response?.data?.message || 'Gagal memuat histori.';
            } finally {
                this.loading = false;
            }
        },
        type(x) { return x.source; },
        code(x) { return x.code; },
        formatDate(x) { return x ? new Date(x).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-'; },
    };
}
</script>
@endsection
