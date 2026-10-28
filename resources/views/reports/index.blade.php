@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div x-data="assetReport()" x-init="load()" x-cloak>
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm text-slate-600">Aktivitas pemasangan dan perbaikan aset</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">Laporan per kecamatan</h2>
        </div>
        <button type="button" @click="downloadCsv()" :disabled="loading || !rows.length" class="action-button disabled:cursor-not-allowed disabled:opacity-50">Unduh CSV</button>
    </div>

    <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
        <form @submit.prevent="load()" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
            <div>
                <label for="report-from" class="field-label">Dari tanggal</label>
                <input id="report-from" x-model="filters.from" type="date" class="field-input">
            </div>
            <div>
                <label for="report-to" class="field-label">Sampai tanggal</label>
                <input id="report-to" x-model="filters.to" type="date" class="field-input">
            </div>
            <button type="submit" :disabled="loading" class="action-button-primary disabled:opacity-60">Terapkan</button>
            <button type="button" @click="reset()" :disabled="loading || (!filters.from && !filters.to)" class="action-button disabled:opacity-50">Reset</button>
        </form>
        <p class="mt-3 text-xs text-slate-500">Pemasangan dihitung dari tanggal pasang. Perbaikan dihitung setiap kali status aset berubah menjadi “perbaikan”.</p>
    </section>

    <div x-show="error" role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <span x-text="error"></span>
        <button type="button" @click="load()" class="ml-2 font-semibold underline">Coba lagi</button>
    </div>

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
                <h3 class="font-semibold text-navy-900">Ringkasan per kecamatan</h3>
                <p class="mt-1 text-xs text-slate-500" x-text="loading ? 'Memuat laporan...' : `${rows.length} kecamatan`"></p>
            </div>
            <p class="text-xs text-slate-500" x-show="filters.from || filters.to" x-text="periodLabel"></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Jumlah pemasangan dan aktivitas perbaikan aset per kecamatan</caption>
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" rowspan="2" class="px-5 py-3">Kecamatan</th>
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
                            <th scope="row" class="px-5 py-4 font-medium text-navy-900" x-text="row.kecamatan"></th>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.pemasangan.lpju"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.pemasangan.rambu"></td>
                            <td class="px-4 py-4 text-right font-semibold tabular-nums text-navy-900" x-text="row.pemasangan.total"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.perbaikan.lpju"></td>
                            <td class="px-4 py-4 text-right tabular-nums text-slate-600" x-text="row.perbaikan.rambu"></td>
                            <td class="px-4 py-4 text-right font-semibold tabular-nums text-navy-900" x-text="row.perbaikan.total"></td>
                        </tr>
                    </template>
                    <tr x-show="!loading && !error && !rows.length"><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">Data kecamatan belum tersedia.</td></tr>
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
        filters: { from: '', to: '' },
        totals: {
            pemasangan: { lpju: 0, rambu: 0, total: 0 },
            perbaikan: { lpju: 0, rambu: 0, total: 0 },
        },
        get periodLabel() {
            const format = (date) => date ? new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
            return this.filters.from && this.filters.to
                ? `${format(this.filters.from)} – ${format(this.filters.to)}`
                : this.filters.from ? `Mulai ${format(this.filters.from)}` : `Sampai ${format(this.filters.to)}`;
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get('/api/reports/installation-repair', {
                    params: {
                        from: this.filters.from || undefined,
                        to: this.filters.to || undefined,
                    },
                });
                const body = response.data;
                this.rows = Array.isArray(body?.data) ? body.data : [];
                this.totals = body?.totals || this.totals;
            } catch (error) {
                this.error = error.response?.status === 401
                    ? 'Sesi login tidak ditemukan.'
                    : error.response?.data?.message || 'Laporan gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },
        reset() {
            this.filters = { from: '', to: '' };
            return this.load();
        },
        // Excel berlokal Indonesia memakai titik koma sebagai pemisah kolom CSV.
        // Angka ditulis tanpa tanda kutip agar terbaca sebagai angka, bukan teks.
        csvContent() {
            const cell = (value) => {
                if (typeof value === 'number') return String(value);
                let text = String(value ?? '');
                if (/^[=+\-@]/.test(text)) text = `'${text}`;
                return /[;"\r\n]/.test(text) ? `"${text.replaceAll('"', '""')}"` : text;
            };
            const lines = [
                ['Kecamatan', 'Pemasangan LPJU', 'Pemasangan Rambu', 'Total Pemasangan', 'Perbaikan LPJU', 'Perbaikan Rambu', 'Total Perbaikan'],
                ...this.rows.map((row) => [row.kecamatan, row.pemasangan.lpju, row.pemasangan.rambu, row.pemasangan.total, row.perbaikan.lpju, row.perbaikan.rambu, row.perbaikan.total]),
                ['Total', this.totals.pemasangan.lpju, this.totals.pemasangan.rambu, this.totals.pemasangan.total, this.totals.perbaikan.lpju, this.totals.perbaikan.rambu, this.totals.perbaikan.total],
            ];
            return `﻿${lines.map((line) => line.map(cell).join(';')).join('\r\n')}`;
        },
        downloadCsv() {
            const blob = new Blob([this.csvContent()], { type: 'text/csv;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'laporan-pemasangan-perbaikan.csv';
            link.click();
            URL.revokeObjectURL(url);
        },
    };
}
</script>
@endsection
