@extends('layouts.app')
@section('title', 'Laporan')
@section('page-title', 'Laporan')
@section('content')
<x-referensi-desa />
<div x-data="assetReport(@js(\App\Models\JenisAset::orderBy('nama')->get()->map(fn ($jenis) => ["lain-{$jenis->id}", $jenis->nama])))" x-init="init()" x-cloak>
    <x-page-header eyebrow="Aktivitas dan kondisi aset LPJU, rambu, dan APIL" title="Laporan per wilayah">
        <div class="relative z-40 w-full sm:w-64">
            <x-searchable-select id="report-type" label="Jenis laporan" model="type" options="reportTypes" placeholder="Pilih jenis laporan..." :clearable="false" />
        </div>
        <button type="button" @click="downloadXlsx()" :disabled="loading || !rows.length" class="action-button disabled:cursor-not-allowed disabled:opacity-50">Unduh Excel</button>
    </x-page-header>

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <form @submit.prevent="load()" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto_auto] xl:items-end">
            <x-searchable-select id="report-kecamatan" label="Kecamatan" model="filters.kecamatan" options="kecamatanOptions" placeholder="Semua kecamatan" empty-text="Kecamatan tidak ditemukan" />
            <div x-show="!filters.kecamatan">
                <span class="field-label">Desa</span>
                <p class="field-input flex items-center bg-slate-50 text-slate-400">Pilih kecamatan dulu</p>
            </div>
            <template x-if="filters.kecamatan">
                <x-searchable-select id="report-desa" label="Desa" model="filters.desa" options="desaOptions" placeholder="Semua desa" empty-text="Desa tidak ditemukan" />
            </template>
            <div x-show="type !== 'aktivitas'" class="md:col-span-2">
                <span class="field-label">Periode</span>
                <p class="field-input flex items-center bg-slate-50 text-slate-500">Kondisi aset saat ini, tanpa periode</p>
            </div>
            <div x-show="type === 'aktivitas'">
                <label for="report-from" class="field-label">Dari tanggal</label>
                <input id="report-from" x-model="filters.from" type="date" class="field-input">
            </div>
            <div x-show="type === 'aktivitas'">
                <label for="report-to" class="field-label">Sampai tanggal</label>
                <input id="report-to" x-model="filters.to" type="date" class="field-input">
            </div>
            <button type="submit" :disabled="loading" class="action-button-primary disabled:opacity-60">Terapkan</button>
            <button type="button" @click="reset()" :disabled="loading || !hasFilters" class="action-button disabled:opacity-50">Reset</button>
        </form>
        <p class="mt-3 text-xs text-slate-500"><span x-show="type !== 'ruas'">Tanpa memilih kecamatan, laporan dirinci per kecamatan. Setelah kecamatan dipilih, laporan dirinci per desa.</span>
            <span x-show="type === 'aktivitas'">Pemasangan dihitung dari tanggal pasang; perbaikan dihitung setiap kali status aset berubah menjadi “perbaikan”.</span>
            <span x-show="type !== 'aktivitas'">Kondisi dihitung dari status setiap aset saat ini: baik, rusak, atau sedang diperbaiki.</span>
            <span x-show="type === 'ruas'">Laporan per ruas jalan dirinci per nama jalan di wilayah terpilih; aset yang ruas jalannya belum diisi dikumpulkan di baris terakhir.</span>
        </p>
    </section>

    <x-alert message="error" class="mt-5">
        <button type="button" @click="load()" class="ml-2 font-semibold underline">Coba lagi</button>
    </x-alert>

    <section x-show="!error" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2" :class="cards.length === 3 && 'lg:grid-cols-3'">
        <template x-for="card in cards" :key="card.label">
            <article class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500" x-text="card.label"></p>
                <p class="mt-2 text-3xl font-semibold tabular-nums text-navy-900" x-text="card.value">0</p>
                <p class="mt-1 text-sm text-slate-500" x-text="card.detail"></p>
            </article>
        </template>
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
            <table class="data-table w-full min-w-[960px] text-left text-sm">
                <caption class="sr-only" x-text="perKondisi ? 'Jumlah aset per wilayah menurut kondisi' : 'Jumlah pemasangan dan aktivitas perbaikan aset per wilayah'"></caption>
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" rowspan="2" class="px-5 py-3" x-text="areaLabel">Kecamatan</th>
                        <template x-for="[group, title] in groups" :key="group">
                            <th scope="colgroup" :colspan="subColumns.length" class="px-5 py-2 text-center" x-text="title"></th>
                        </template>
                    </tr>
                    <tr>
                        <template x-for="column in valueColumns" :key="column.id">
                            <th scope="col" class="px-4 py-2 text-right" x-text="column.label"></th>
                        </template>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <template x-for="row in rows" :key="row.kode">
                        <tr class="hover:bg-slate-50">
                            <th scope="row" class="px-5 py-4 font-medium text-navy-900" x-text="row.nama"></th>
                            <template x-for="column in valueColumns" :key="column.id">
                                <td class="px-4 py-4 text-right tabular-nums" :class="column.key === 'total' ? 'font-semibold text-navy-900' : 'text-slate-600'" x-text="row[column.group]?.[column.key] ?? 0"></td>
                            </template>
                        </tr>
                    </template>
                    <tr x-show="!loading && !error && !rows.length"><td :colspan="valueColumns.length + 1" class="px-5 py-12 text-center text-sm text-slate-500">Data wilayah belum tersedia.</td></tr>
                </tbody>
                <tfoot x-show="!loading && !error && rows.length" class="border-t-2 border-border bg-slate-50 font-semibold text-navy-900">
                    <tr>
                        <th scope="row" class="px-5 py-4">Total</th>
                        <template x-for="column in valueColumns" :key="column.id">
                            <td class="px-4 py-4 text-right tabular-nums" x-text="totals[column.group]?.[column.key] ?? 0"></td>
                        </template>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
<script>
function assetReport(extraColumns = []) {
    return {
        loading: false,
        error: '',
        rows: [],
        level: 'kecamatan',
        kecamatanList: [],
        desaList: [],
        filters: { kecamatan: '', desa: '', from: '', to: '' },
        // aktivitas = pemasangan dan perbaikan pada periode; kondisi = jumlah aset baik/rusak/perbaikan saat ini.
        type: 'aktivitas',
        reportTypes: [{ value: 'aktivitas', label: 'Pemasangan & perbaikan' }, { value: 'kondisi', label: 'Kondisi aset' }, { value: 'ruas', label: 'Kondisi per ruas jalan' }],
        // Kondisi aset dan kondisi per ruas jalan memakai susunan tabel yang sama.
        get perKondisi() { return ['kondisi', 'ruas'].includes(this.applied.type); },
        // Filter yang benar-benar dipakai untuk data yang sedang tampil (kolom tabel, judul, dan file Excel mengikuti ini).
        applied: { kecamatan: '', desa: '', from: '', to: '', type: 'aktivitas' },
        totals: {},
        get kecamatanOptions() {
            return this.kecamatanList.map((item) => ({ value: item.kode, label: item.kecamatan }));
        },
        get desaOptions() {
            return this.desaList
                .filter((item) => String(item.kd_kec) === String(this.filters.kecamatan))
                .map((item) => ({ value: item.id, label: item.desa }));
        },
        get hasFilters() { return Object.values(this.filters).some(Boolean); },
        assetColumns: [['lpju', 'LPJU'], ['rambu', 'Rambu'], ['apil', 'APIL']],
        // Jenis aset tambahan Master data: hanya di laporan kondisi (tidak punya histori pemasangan/perbaikan).
        extraColumns,
        // Aktivitas: kelompok Pemasangan dan Perbaikan, kolom per jenis aset. Kondisi: kelompok per jenis aset, kolom per status.
        get groups() {
            return this.perKondisi
                ? [...this.assetColumns, ...this.extraColumns, ['semua', 'Semua aset']]
                : [['pemasangan', 'Pemasangan'], ['perbaikan', 'Perbaikan']];
        },
        get subColumns() {
            return this.perKondisi
                ? [['baik', 'Baik'], ['rusak', 'Rusak'], ['perbaikan', 'Perbaikan'], ['total', 'Total']]
                : [...this.assetColumns, ['total', 'Total']];
        },
        get valueColumns() {
            return this.groups.flatMap(([group]) => this.subColumns.map(([key, label]) => ({ id: `${group}.${key}`, group, key, label })));
        },
        count(group, key) { return this.totals[group]?.[key] ?? 0; },
        breakdown(key, group = null) { return (group ? this.assetColumns : [...this.assetColumns, ...this.extraColumns]).map(([jenis, label]) => `${group ? this.count(group, jenis) : this.count(jenis, key)} ${label}`).join(' · '); },
        get cards() {
            return this.perKondisi
                ? [
                    { label: 'Jumlah aset', value: this.count('semua', 'total'), detail: this.breakdown('total') },
                    { label: 'Aset rusak', value: this.count('semua', 'rusak'), detail: this.breakdown('rusak') },
                    { label: 'Sedang diperbaiki', value: this.count('semua', 'perbaikan'), detail: this.breakdown('perbaikan') },
                ]
                : [
                    { label: 'Pemasangan pada periode', value: this.count('pemasangan', 'total'), detail: this.breakdown(null, 'pemasangan') },
                    { label: 'Aktivitas perbaikan pada periode', value: this.count('perbaikan', 'total'), detail: this.breakdown(null, 'perbaikan') },
                ];
        },
        get areaLabel() { return ({ desa: 'Desa', ruas: 'Ruas jalan' })[this.level] || 'Kecamatan'; },
        kecamatanName(kode) { return this.kecamatanList.find((item) => String(item.kode) === String(kode))?.kecamatan || ''; },
        desaName(id) { return this.desaList.find((item) => String(item.id) === String(id))?.desa || ''; },
        get regionLabel() {
            if (!this.applied.kecamatan) return 'Semua kecamatan';
            const district = `Kecamatan ${this.kecamatanName(this.applied.kecamatan)}`;
            return this.applied.desa ? `${district}, Desa ${this.desaName(this.applied.desa)}` : district;
        },
        get tableTitle() {
            if (this.level === 'ruas') return `Kondisi per ruas jalan, ${this.regionLabel}`;
            return this.level === 'desa' ? `Ringkasan per desa, ${this.regionLabel}` : 'Ringkasan per kecamatan';
        },
        get periodLabel() {
            if (this.perKondisi) return 'Kondisi saat ini';
            const { from, to } = this.applied;
            if (!from && !to) return 'Semua tanggal';
            const format = (date) => new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            return from && to ? `${format(from)} – ${format(to)}` : from ? `Mulai ${format(from)}` : `Sampai ${format(to)}`;
        },
        async init() {
            // Desa yang dipilih harus berada di kecamatan terpilih: ganti kecamatan = kosongkan desa.
            this.$watch('filters.kecamatan', () => { this.filters.desa = ''; });
            const jenis = new URLSearchParams(location.search).get('jenis');
            if (['kondisi', 'ruas'].includes(jenis)) this.type = jenis;
            this.$watch('type', (type) => {
                if (!type) return;
                history.replaceState(null, '', type === 'aktivitas' ? location.pathname : `?jenis=${type}`);
                window.dispatchEvent(new Event('url-changed'));
                this.load();
            });
            const [districts, villages] = await Promise.all([
                window.axios.get('/referensi/kecamatan').catch(() => null),
                (window.referensiDesa?.() ?? window.axios.get('/referensi/desa')).catch(() => null),
            ]);
            this.kecamatanList = Array.isArray(districts?.data) ? [...districts.data].sort((a, b) => a.kecamatan.localeCompare(b.kecamatan)) : [];
            this.desaList = Array.isArray(villages?.data) ? villages.data : [];
            await this.load();
        },
        async load() {
            const type = this.type;
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get('/reports/data', {
                    params: {
                        jenis_laporan: type,
                        kecamatan: this.filters.kecamatan || undefined,
                        desa: this.filters.desa || undefined,
                        from: (type === 'aktivitas' && this.filters.from) || undefined,
                        to: (type === 'aktivitas' && this.filters.to) || undefined,
                    },
                });
                // Jenis laporan diganti saat permintaan ini berjalan: biarkan permintaan terbaru yang mengisi tabel.
                if (type !== this.type) return;
                const body = response.data;
                this.rows = Array.isArray(body?.data) ? body.data : [];
                this.totals = body?.totals || {};
                this.level = body?.level || 'kecamatan';
                this.applied = { ...this.filters, type };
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
            const counts = (item, style) => this.valueColumns.map((column) => ({ value: item[column.group]?.[column.key] ?? 0, style }));
            const names = [this.areaLabel, 'Total', ...this.rows.map((row) => String(row.nama ?? ''))];
            // Kelompok pertama mulai di kolom B; tiap kelompok selebar subColumns.
            const span = this.subColumns.length;
            const column = (index) => String.fromCharCode(66 + index);
            const groupHeader = (title) => [header(title), ...Array(span - 1).fill(header(''))];
            const kondisi = this.perKondisi;
            const judul = { aktivitas: 'LAPORAN PEMASANGAN DAN PERBAIKAN ASET LPJU, RAMBU, DAN APIL', kondisi: 'LAPORAN KONDISI ASET LPJU, RAMBU, DAN APIL', ruas: 'LAPORAN KONDISI ASET PER RUAS JALAN' }[this.applied.type || 'aktivitas'];

            return {
                sheetName: 'Laporan',
                widths: [Math.min(Math.max(...names.map((name) => name.length)) + 4, 45), ...this.valueColumns.map(() => 11)],
                merges: ['A7:A8', ...this.groups.map((group, index) => `${column(index * span)}7:${column(index * span + span - 1)}7`)],
                rows: [
                    [{ value: judul, style: 'title' }],
                    ['Dinas Perumahan, Kawasan Permukiman dan Perhubungan Kabupaten Kebumen'],
                    [label('Wilayah'), this.regionLabel],
                    [label('Periode'), kondisi ? `Kondisi per ${downloaded}` : this.periodLabel],
                    [label('Diunduh'), downloaded],
                    [],
                    [{ value: this.areaLabel, style: 'headerLeft' }, ...this.groups.flatMap(([, title]) => groupHeader(title))],
                    [{ value: '', style: 'headerLeft' }, ...this.valueColumns.map((item) => header(item.label))],
                    ...this.rows.map((row) => [{ value: row.nama, style: 'text' }, ...counts(row, 'number')]),
                    [{ value: 'Total', style: 'totalLabel' }, ...counts(this.totals, 'totalNumber')],
                ],
            };
        },
        get fileName() {
            const slug = (text) => text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            const region = this.applied.kecamatan ? `-${slug(this.regionLabel.replace(/^Kecamatan /, ''))}` : '';
            return `laporan-${({ aktivitas: 'pemasangan-perbaikan', kondisi: 'kondisi-aset', ruas: 'per-ruas-jalan' })[this.applied.type || 'aktivitas']}${region}.xlsx`;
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
