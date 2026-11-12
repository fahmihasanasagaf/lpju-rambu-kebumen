@extends('layouts.app')

@php($isAdmin = auth()->user()?->role === 'admin')

@section('title', ($isAdmin ? 'Dashboard Admin' : 'Dashboard').' - LPJU & Rambu')
@section('page-title', $isAdmin ? 'Dashboard admin' : 'Dashboard operasional')

@section('content')
@include('components.asset-marker')
@if ($isAdmin)
@include('dashboard._admin')
@else
@include('dashboard._operator')
@endif
    <section class="mt-6 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="flex items-start justify-between border-b border-border px-5 py-4">
            <div><p class="text-xs font-semibold uppercase tracking-widest text-teal-600">PETA ASET</p>
                <h3 class="mt-1 text-xl font-semibold text-navy-900">Sebaran aset Kebumen</h3>
                <p class="mt-1 text-sm text-slate-600">Pantau lokasi LPJU, Rambu, dan APIL. Warna marker mengikuti status aset.</p></div>
        </div>
        <div class="p-4">
            @include('partials.asset-map-panel', ['hideAssetMapHeader' => true])
        </div>
    </section>
<script>
const dashboardApiBase = @json(url('/api'));
const dashboardAssetsBase = @json(url('/assets'));

// Helper format bersama untuk dashboard admin dan operator.
const dashboardHelpers = {
    number(value) { return Number(value || 0).toLocaleString('id-ID'); },
    complaintCode(id) { return `ADUAN-${String(id).padStart(6, '0')}`; },
    ageLabel(days) {
        if (!days) return 'Hari ini';
        return days === 1 ? 'Kemarin' : `${days} hari lalu`;
    },
    durationLabel(days) {
        if (days < 1) return 'kurang dari sehari';
        return `${String(days).replace('.', ',')} hari`;
    },
    categoryLabel(value) {
        return { lampu_mati: 'Lampu mati', kerusakan_fisik: 'Kerusakan fisik', rambu_tidak_jelas: 'Rambu tidak jelas', lainnya: 'Lainnya' }[value] || 'Lainnya';
    },
    statusText(status) {
        return { baik: 'Baik', perbaikan: 'Perbaikan', rusak: 'Rusak', baru: 'Baru', dikonfirmasi: 'Dikonfirmasi', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' }[status] || 'Belum ada';
    },
    dateLabel(value) {
        if (!value) return '-';
        return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(value));
    },
    assetEditUrl(asset) { return `${dashboardAssetsBase}/${asset.jenis}/${asset.id}/edit`; },
};

function emptyWork() {
    return {
        aduan: { baru: 0, dikonfirmasi: 0, diproses: 0, selesai: 0, ditolak: 0, total: 0 },
        assets: { baik: 0, perbaikan: 0, rusak: 0, total: 0 },
        queue: { baru: [], dikonfirmasi: [], diproses: [] },
        perlu_perhatian: [],
        aktivitas_saya: [],
        kinerja: { selesai_bulan_ini: 0, rata_hari_selesai: null, tertua_terbuka_hari: null },
    };
}

// Data kerja (antrean, kinerja) dari /api/overview, dipakai kedua dashboard.
function workOverviewState() {
    return {
        ...dashboardHelpers,
        loadingWork: true,
        workError: '',
        work: emptyWork(),
        queueLanes: [
            { key: 'baru', title: 'Perlu dikonfirmasi', hint: 'Cek di lokasi, lalu konfirmasi atau tolak.' },
            { key: 'dikonfirmasi', title: 'Siap diperbaiki', hint: 'Aset sudah ditandai rusak.' },
            { key: 'diproses', title: 'Sedang diperbaiki', hint: 'Tandai selesai setelah aset kembali baik.' },
        ],
        // Antrean per tahap dibuka per halaman (3 aduan, terbaru di atas), dimulai dari halaman pertama di /api/overview.
        queuePageSize: 3,
        lanePages: { baru: 1, dikonfirmasi: 1, diproses: 1 },
        laneLoading: { baru: false, dikonfirmasi: false, diproses: false },
        laneLast(key) { return Math.max(1, Math.ceil((this.work.aduan[key] || 0) / this.queuePageSize)); },
        async loadLane(key, page) {
            if (page < 1 || page > this.laneLast(key)) return;
            this.laneLoading[key] = true;
            try {
                const response = await window.axios.get(`${dashboardApiBase}/overview/queue/${key}`, { params: { page } });
                this.work.queue[key] = Array.isArray(response.data?.data) ? response.data.data : [];
                this.work.aduan[key] = Number(response.data?.total ?? this.work.aduan[key]);
                this.lanePages[key] = Number(response.data?.current_page ?? page);
            } catch (error) {
                this.workError = 'Antrean aduan gagal dimuat.';
            } finally {
                this.laneLoading[key] = false;
            }
        },
        async loadWork() {
            this.loadingWork = true;
            this.workError = '';
            try {
                const response = await window.axios.get(`${dashboardApiBase}/overview`);
                this.work = { ...emptyWork(), ...response.data };
                this.lanePages = { baru: 1, dikonfirmasi: 1, diproses: 1 };
            } catch (error) {
                this.workError = 'Ringkasan kerja gagal dimuat.';
            } finally {
                this.loadingWork = false;
            }
        },
    };
}
</script>
@endsection
