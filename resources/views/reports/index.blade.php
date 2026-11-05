@extends('layouts.app')
@section('title', 'Laporan')
@section('page-title', 'Laporan')
@section('content')
<div x-data="assetReport()" x-init="init()" x-cloak>
    <x-page-header eyebrow="Aktivitas pemasangan dan perbaikan aset" title="Laporan per wilayah">
        <button type="button" @click="downloadXlsx()" :disabled="loading || !rows.length" class="action-button disabled:cursor-not-allowed disabled:opacity-50">Unduh Excel</button>
    </x-page-header>

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <form @submit.prevent="load()" class="grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto_auto] xl:items-end">
            <x-searchable-select id="report-kecamatan" label="Kecamatan" model="filters.kecamatan" options="kecamatanOptions" placeholder="Semua kecamatan" empty-text="Kecamatan tidak ditemukan" class="z-30" />
            <div x-show="!filters.kecamatan">
                <span class="field-label">Desa</span>
                <p class="field-input flex items-center bg-slate-50 text-slate-400">Pilih kecamatan dulu</p>
            </div>
            <template x-if="filters.kecamatan">
                <x-searchable-select id="report-desa" label="Desa" model="filters.desa" options="desaOptions" placeholder="Semua desa" empty-text="Desa tidak ditemukan" />
            </template>
            <div>
                <label for="report-from" class="field-label">Dari tanggal</label>
                <input id="report-from" x-model="filters.from" type="date" class="field-input">
            </div>
            <div>
                <label for="report-to" class="field-label">Sampai tanggal</label>
                <input id="report-to" x-model="filters.to" type="date" class="field-input">
            </div>
            <button type="submit" :disabled="loading" class="action-button-primary disabled:opacity-60">Terapkan</button>
            <button type="button" @click="reset()" :disabled="loading || !hasFilters" class="action-button disabled:opacity-50">Reset</button>
        </form>
        <p class="mt-3 text-xs text-slate-500">Tanpa memilih kecamatan, laporan dirinci per kecamatan. Setelah kecamatan dipilih, laporan dirinci per desa. Pemasangan dihitung dari tanggal pasang; perbaikan dihitung setiap kali status aset berubah menjadi “perbaikan”.</p>
    </section>

    <x-alert message="error" class="mt-5">
        <button type="button" @click="load()" class="ml-2 font-semibold underline">Coba lagi</button>
    </x-alert>

    <section x-show="!error" class="mt-5 grid gap-4 sm:grid-cols-2">
        <article class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pemasangan pada periode</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-navy-900" x-text="totals.pemasangan.total">0</p>
            <p class="mt-1 text-sm text-slate-500"><span x-text="totals.pemasangan.lpju">0</span> LPJU <span aria-hidden="true">·</span> <span x-text="totals.pemasangan.rambu">0</span> rambu</p>
        </article>
        <article class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Aktivitas perbaikan pada periode</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-navy-900" x-text="totals.perbaikan.total">0</p>
            <p class="mt-1 text-sm text-slate-500"><span x-text="totals.perbaikan.lpju">0</span> LPJU <span aria-hidden="true">·</span> <span x-text="totals.perbaikan.rambu">0</span> rambu</p>
        </article>
    </section>

    <section class="mt-5 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-1 border-b border-border px-5 py-4 sm:flex-row sm:items-center">
            <div>
                <h3 class="font-semibold text-navy-900" x-text="tableTitle">Ringkasan per kecamatan</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="loading ? 'Memuat laporan...' : `${rows.length} ${areaLabel.toLowerCase()}`"></p>
            </div>
            <p class="text-xs text-slate-500" x-text="periodLabel"></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Jumlah pemasangan dan aktivitas perbaikan aset per wilayah</caption>
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" rowspan="2" class="px-5 py-3" x-text="areaLabel">Kecamatan</th>
                        <th scope="colgroup" colspan="3" class="px-5 py-2 text-center">Pemasangan</th>
                        <th scope="colgroup" colspan="3" class="px-5 py-2 text-center">Perbaikan</th>
                    </tr>
                    <tr>
                        <th scope="col" class="px-4 py-2 text-right">LPJU</th><th scope="col" class="px-4 py-2 text-right">Rambu</th><th scope="col" class="px-4 py-2 text-right">Total</th>
                        <th scope="col" class="px-4 py-2 text-right">LPJU</th><th scope="col" class="px-4 py-2 text-right">Rambu</th><th scope="col" class="px-4 py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="row in rows" :key="row.kode">
                        <tr class="hover:bg-slate-50">
                            <th scope="row" class="px-5 py-4 font-medium text-navy-900" x-text="row.nama"></th>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.pemasangan.lpju"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.pemasangan.rambu"></td>
                            <td class="px-4 py-4 text-right font-semibold tabular-nums text-navy-900" x-text="row.pemasangan.total"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.perbaikan.lpju"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.perbaikan.rambu"></td>
                            <td class="px-4 py-4 text-right font-semibold tabular-nums text-navy-900" x-text="row.perbaikan.total"></td>
                        </tr>
                    </template>
                    <tr x-show="!loading && !error && !rows.length"><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">Data wilayah belum tersedia.</td></tr>
                </tbody>
                <tfoot x-show="!loading && !error && rows.length" class="border-t-2 border-border bg-slate-50 font-semibold text-navy-900">
                    <tr>
                        <th scope="row" class="px-5 py-4">Total</th>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.pemasangan.lpju"></td>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.pemasangan.rambu"></td>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.pemasangan.total"></td>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.perbaikan.lpju"></td>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.perbaikan.rambu"></td>
                        <td class="px-4 py-4 text-right tabular-nums" x-text="totals.perbaikan.total"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
<script>
function assetReport() {
    return {
        loading: false,
        error: '',
        rows: [],
        level: 'kecamatan',
        kecamatanList: [],
        desaList: [],
        filters: { kecamatan: '', desa: '', from: '', to: '' },
        // Filter yang benar-benar dipakai untuk data yang sedang tampil (judul tabel dan file Excel mengikuti ini).
        applied: { kecamatan: '', desa: '', from: '', to: '' },
        totals: {
            pemasangan: { lpju: 0, rambu: 0, total: 0 },
            perbaikan: { lpju: 0, rambu: 0, total: 0 },
        },
        get kecamatanOptions() {
            return this.kecamatanList.map((item) => ({ value: item.kode, label: item.kecamatan }));
        },
        get desaOptions() {
            return this.desaList
                .filter((item) => String(item.kd_kec) === String(this.filters.kecamatan))
                .map((item) => ({ value: item.id, label: item.desa }));
        },
        get hasFilters() { return Object.values(this.filters).some(Boolean); },
        get areaLabel() { return this.level === 'desa' ? 'Desa' : 'Kecamatan'; },
        kecamatanName(kode) { return this.kecamatanList.find((item) => String(item.kode) === String(kode))?.kecamatan || ''; },
        desaName(id) { return this.desaList.find((item) => String(item.id) === String(id))?.desa || ''; },
        get regionLabel() {
            if (!this.applied.kecamatan) return 'Semua kecamatan';
            const district = `Kecamatan ${this.kecamatanName(this.applied.kecamatan)}`;
            return this.applied.desa ? `${district}, Desa ${this.desaName(this.applied.desa)}` : district;
        },
        get tableTitle() {
            return this.level === 'desa' ? `Ringkasan per desa, ${this.regionLabel}` : 'Ringkasan per kecamatan';
        },
        get periodLabel() {
            const { from, to } = this.applied;
            if (!from && !to) return 'Semua tanggal';
            const format = (date) => new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            return from && to ? `${format(from)} – ${format(to)}` : from ? `Mulai ${format(from)}` : `Sampai ${format(to)}`;
        },
        async init() {
            // Desa yang dipilih harus berada di kecamatan terpilih: ganti kecamatan = kosongkan desa.
            this.$watch('filters.kecamatan', () => { this.filters.desa = ''; });
            const [districts, villages] = await Promise.all([
                window.axios.get('/api/kecamatan').catch(() => null),
                window.axios.get('/api/desa').catch(() => null),
            ]);
            this.kecamatanList = Array.isArray(districts?.data) ? [...districts.data].sort((a, b) => a.kecamatan.localeCompare(b.kecamatan)) : [];
            this.desaList = Array.isArray(villages?.data) ? villages.data : [];
            await this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get('/api/reports/installation-repair', {
                    params: {
                        kecamatan: this.filters.kecamatan || undefined,
                        desa: this.filters.desa || undefined,
                        from: this.filters.from || undefined,
                        to: this.filters.to || undefined,
                    },
                });
                const body = response.data;
                this.rows = Array.isArray(body?.data) ? body.data : [];
                this.totals = body?.totals || this.totals;
                this.level = body?.level || 'kecamatan';
                this.applied = { ...this.filters };
            } catch (error) {
                this.error = error.response?.status === 401
                    ? 'Sesi login tidak ditemukan.'
                    : error.response?.data?.message || 'Laporan gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },
        reset() {
            this.filters = { kecamatan: '', desa: '', from: '', to: '' };
            return this.load();
        },
        // Isi file Excel: judul laporan di atas, lalu tabel dengan header dua baris seperti di halaman.
        // Lebar kolom wilayah mengikuti nama terpanjang agar tidak terpotong saat dibuka.
        sheet(downloadedAt = new Date()) {
            const downloaded = downloadedAt.toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            const label = (value) => ({ value, style: 'bold' });
            const header = (value) => ({ value, style: 'header' });
            const counts = (item, style) => [item.pemasangan.lpju, item.pemasangan.rambu, item.pemasangan.total, item.perbaikan.lpju, item.perbaikan.rambu, item.perbaikan.total]
                .map((value) => ({ value, style }));
            const names = [this.areaLabel, 'Total', ...this.rows.map((row) => String(row.nama ?? ''))];

            return {
                sheetName: 'Laporan',
                widths: [Math.min(Math.max(...names.map((name) => name.length)) + 4, 45), 11, 11, 11, 11, 11, 11],
                merges: ['A7:A8', 'B7:D7', 'E7:G7'],
                rows: [
                    [{ value: 'LAPORAN PEMASANGAN DAN PERBAIKAN ASET LPJU DAN RAMBU', style: 'title' }],
                    ['Dinas Perhubungan Kabupaten Kebumen'],
                    [label('Wilayah'), this.regionLabel],
                    [label('Periode'), this.periodLabel],
                    [label('Diunduh'), downloaded],
                    [],
                    [{ value: this.areaLabel, style: 'headerLeft' }, header('Pemasangan'), header(''), header(''), header('Perbaikan'), header(''), header('')],
                    [{ value: '', style: 'headerLeft' }, ...['LPJU', 'Rambu', 'Total', 'LPJU', 'Rambu', 'Total'].map(header)],
                    ...this.rows.map((row) => [{ value: row.nama, style: 'text' }, ...counts(row, 'number')]),
                    [{ value: 'Total', style: 'totalLabel' }, ...counts(this.totals, 'totalNumber')],
                ],
            };
        },
        get fileName() {
            const slug = (text) => text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            const region = this.applied.kecamatan ? `-${slug(this.regionLabel.replace(/^Kecamatan /, ''))}` : '';
            return `laporan-pemasangan-perbaikan${region}.xlsx`;
        },
        downloadXlsx() {
            const blob = new Blob([window.buildXlsx(this.sheet())], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = this.fileName;
            link.click();
            URL.revokeObjectURL(url);
        },
    };
}
</script>
@endsection
