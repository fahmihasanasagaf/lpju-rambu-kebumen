@extends('layouts.app')

@php($isAdmin = auth()->user()?->role === 'admin')

@section('title', ($isAdmin ? 'Dashboard Admin' : 'Dashboard').' - LPJU & Rambu')
@section('page-title', $isAdmin ? 'Dashboard admin' : 'Dashboard operasional')

@section('content')
@include('components.asset-marker')
@if ($isAdmin)
@include('dashboard._admin')
@else
<div x-data="dashboardSummary()" x-init="init()" x-cloak>
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="text-sm text-slate-600">Ringkasan pemantauan hari ini</p><h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">Selamat bekerja, <span x-text="$store.auth.user?.name || 'Petugas'">Petugas</span></h2></div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto"><div class="inline-flex items-center gap-2 rounded-full border border-border bg-white px-3 py-2 text-xs font-medium text-slate-600"><span class="h-2 w-2 rounded-full bg-teal-500"></span> Sistem aktif <span class="text-slate-300">•</span> {{ now()->format('d M Y') }}</div></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['label' => 'Total LPJU', 'value' => '—', 'meta' => '—', 'color' => 'teal'], ['label' => 'Total Rambu', 'value' => '—', 'meta' => '—', 'color' => 'yellow'], ['label' => 'Aduan masuk', 'value' => '—', 'meta' => '—', 'color' => 'orange'], ['label' => 'Aduan selesai', 'value' => '—', 'meta' => '—', 'color' => 'blue']] as $stat)
            <article class="rounded-2xl border border-border bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><p class="text-sm font-medium text-slate-600">{{ $stat['label'] }}</p><span class="h-3 w-3 rounded-full bg-{{ $stat['color'] }}-400"></span></div><p class="mt-4 text-3xl font-semibold tracking-tight text-navy-900"><span x-text="stats['{{ $stat['label'] }}']">{{ $stat['value'] }}</span></p><p class="mt-2 text-xs text-slate-500" x-text="metas['{{ $stat['label'] }}']">{{ $stat['meta'] }}</p></article>
        @endforeach
    </div>
    <div class="mt-6">
        <section x-data="dashboardComplaints()" x-init="init()" class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm"><div class="flex items-center justify-between border-b border-border px-5 py-4"><div><h3 class="font-semibold text-navy-900">Aduan terbaru</h3><p class="mt-1 text-xs text-slate-500" x-text="loading ? 'Memuat aduan...' : `${items.length} laporan terbaru`">Prioritas penanganan lapangan</p></div><a href="{{ route('complaints.index') }}" class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold text-teal-700 hover:bg-teal-50">Lihat semua</a></div><div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><caption class="sr-only">Daftar aduan terbaru</caption><thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-3 font-semibold">Aset</th><th class="px-5 py-3 font-semibold">Wilayah</th><th class="px-5 py-3 font-semibold">Tanggal</th><th class="px-5 py-3 font-semibold">Status</th></tr></thead><tbody class="divide-y divide-border"><template x-for="item in items" :key="item.id"><tr class="hover:bg-slate-50"><td class="px-5 py-4 font-semibold text-navy-900"><a :href="`{{ url("/complaints") }}/${item.id}`" class="text-teal-700 hover:underline" x-text="code(item)"></a></td><td class="px-5 py-4 text-slate-600" x-text="item.alamat_kejadian || item.aset?.alamat || '-'"></td><td class="px-5 py-4 text-slate-600" x-text="item.tanggal_aduan || '-'"></td><td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="statusClass(item.status_aduan)" x-text="item.status_aduan"></span></td></tr></template><tr x-show="!loading && !items.length"><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada aduan.</td></tr></tbody></table></div></section></div>
</div>
@endif
    <section class="mt-6 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex items-start justify-between border-b border-border px-5 py-4">
            <div><p class="text-xs font-semibold uppercase tracking-widest text-teal-600">PETA ASET</p>
                <h3 class="mt-1 text-xl font-semibold text-navy-900">Sebaran aset Kebumen</h3>
                <p class="mt-1 text-sm text-slate-600">Pantau lokasi LPJU dan Rambu. Warna marker mengikuti status aset.</p></div>
        </div>
        <div class="p-4">
            @include('partials.asset-map-panel', ['hideAssetMapHeader' => true])
        </div>
    </section>
<script>
const dashboardApiBase = @json(url('/api'));

function dashboardSummary() {
    return {
        stats: { 'Total LPJU': '—', 'Total Rambu': '—', 'Aduan masuk': '—', 'Aduan selesai': '—' },
        metas: { 'Total LPJU': 'Memuat...', 'Total Rambu': 'Memuat...', 'Aduan masuk': 'Memuat...', 'Aduan selesai': 'Memuat...' },
        async init() {
            const summary = (response) => {
                let value = response?.data ?? response;
                while (value && value.data && typeof value.data === 'object' && !Array.isArray(value.data)) value = value.data;
                return value || {};
            };
            try {
                const response = await window.axios.get(`${dashboardApiBase}/summary`);
                const data = summary(response);
                const number = (value) => Number(value).toLocaleString('id-ID');
                if (Number.isFinite(Number(data.total_lpju))) this.stats['Total LPJU'] = number(data.total_lpju);
                if (Number.isFinite(Number(data.total_rambu))) this.stats['Total Rambu'] = number(data.total_rambu);
                if (Number.isFinite(Number(data.total_aduan))) this.stats['Aduan masuk'] = number(data.total_aduan);
                if (Number.isFinite(Number(data.persentase_selesai))) this.stats['Aduan selesai'] = `${Number(data.persentase_selesai)}%`;
                this.metas['Total LPJU'] = `+${number(data.lpju_baru_bulan_ini ?? 0)} aset bulan ini`;
                this.metas['Total Rambu'] = `+${number(data.rambu_baru_bulan_ini ?? 0)} aset bulan ini`;
                this.metas['Aduan masuk'] = `${number(data.perlu_ditindak ?? 0)} perlu ditindak`;
                this.metas['Aduan selesai'] = `${number(data.selesai ?? 0)} dari ${number(data.total_aduan ?? 0)} aduan`;
            } catch (error) {
                this.metas['Total LPJU'] = 'Gagal memuat ringkasan.';
                this.metas['Total Rambu'] = 'Gagal memuat ringkasan.';
                this.metas['Aduan masuk'] = 'Gagal memuat ringkasan.';
                this.metas['Aduan selesai'] = 'Gagal memuat ringkasan.';
            }
        },
    };
}

function dashboardComplaints() {
    return {
        items: [], loading: true, error: '',
        async init() {
            try {
                const response = await window.axios.get(`${dashboardApiBase}/aduan`);
                let body = response?.data ?? response;
                while (body && !Array.isArray(body) && body.data !== undefined) body = body.data;
                this.items = (Array.isArray(body) ? body : []).sort((a, b) => String(b.tanggal_aduan || '').localeCompare(String(a.tanggal_aduan || ''))).slice(0, 5);
            } catch (error) { this.error = 'Gagal memuat data aduan.'; }
            finally { this.loading = false; }
        },
        code(item) { return `ADUAN-${String(item.id).padStart(6, '0')}`; },
        statusClass(status) { return ({ baru: 'bg-red-100 text-red-800', dikonfirmasi: 'bg-orange-100 text-orange-800', diproses: 'bg-yellow-100 text-yellow-800', selesai: 'bg-teal-100 text-teal-800', ditolak: 'bg-slate-200 text-slate-700' })[status] || 'bg-slate-100 text-slate-700'; },
    };
}

</script>
@endsection
