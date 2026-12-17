@php
    // Tombol besar "Mau melakukan apa?": ikon, judul, dan penjelasan singkat.
    $pintasan = [
        ['url' => route('complaints.index'), 'judul' => 'Tangani aduan', 'ket' => 'Lihat laporan warga', 'ikon' => 'M12 8v4m0 3.5v.01M5 4h14a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-6l-4 3v-3H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z'],
        ['url' => route('assets.index'), 'judul' => 'Cari aset', 'ket' => 'Lihat atau ubah data', 'ikon' => 'm20 20-4.5-4.5M17.5 11a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z'],
        ['url' => route('assets.ruas-jalan.create'), 'judul' => 'Tambah aset', 'ket' => 'Banyak titik, satu jalan', 'ikon' => 'M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21Zm0-14.5v6m-3-3h6'],
        ['url' => route('assets.ambil-titik'), 'judul' => 'Ambil titik', 'ket' => 'Isi lokasi yang kosong', 'ikon' => 'M12 2.5v3m0 13v3M2.5 12h3m13 0h3M18.5 12a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Zm-4.5 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z'],
        ['url' => route('reports.index'), 'judul' => 'Buat laporan', 'ket' => 'Unduh ke Excel', 'ikon' => 'M4 19V5m0 14h16M8 15V9m4 6V5m4 10v-4m4 4V7'],
        ['url' => route('users.index'), 'judul' => 'Kelola petugas', 'ket' => 'Akun dan kata sandi', 'ikon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-8a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-3v6m3-3h-6'],
    ];
    // Jam aplikasi memakai UTC, sedangkan sapaan dan tanggal mengikuti waktu Kebumen (WIB).
    $sekarang = now('Asia/Jakarta');
    $salam = match (true) {
        $sekarang->hour < 11 => 'Selamat pagi',
        $sekarang->hour < 15 => 'Selamat siang',
        $sekarang->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
@endphp
<div x-data="adminOverview()" x-init="init()" class="admin-dashboard">
    <section class="admin-hero" aria-labelledby="admin-hero-title">
        <div>
            <p class="admin-hero__date">{{ $sekarang->locale('id')->translatedFormat('l, d F Y') }}</p>
            <h2 id="admin-hero-title" class="admin-hero__title">{{ $salam }}, <span x-text="$store.auth.user?.name || '{{ auth()->user()?->name }}'">{{ auth()->user()?->name }}</span></h2>
            <p class="admin-hero__lead" x-text="loading ? 'Menyiapkan ringkasan hari ini...' : ringkasan">Menyiapkan ringkasan hari ini...</p>
        </div>
    </section>

    <section aria-labelledby="pintasan-judul">
        <h3 id="pintasan-judul" class="dash-heading">Mau melakukan apa?</h3>
        <nav class="dash-shortcuts" aria-label="Pintasan">
            @foreach ($pintasan as $item)
                <a href="{{ $item['url'] }}" class="dash-shortcut">
                    <span class="dash-shortcut__icon"><svg aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item['ikon'] }}" /></svg></span>
                    <span class="dash-shortcut__title">{{ $item['judul'] }}</span>
                    <span class="dash-shortcut__hint">{{ $item['ket'] }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    <div x-cloak x-show="error" role="alert" class="admin-alert">
        <span x-text="error"></span>
        <button type="button" @click="init()" class="admin-alert__retry">Coba lagi</button>
    </div>

    <section aria-labelledby="angka-judul">
        <h3 id="angka-judul" class="dash-heading">Keadaan sekarang <span>Klik kotaknya untuk melihat daftarnya</span></h3>
        <div class="admin-kpis">
            <a href="{{ route('assets.index') }}" class="admin-kpi">
                <p class="admin-kpi__label">Semua aset</p>
                <p class="admin-kpi__value"><span x-show="!loading" x-text="number(totalAssets)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
                <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : conditionRows.map((row) => `${number(row.total)} ${row.label}`).join(', ')"></p>
            </a>
            <a href="{{ route('assets.index', ['status' => 'rusak']) }}" class="admin-kpi admin-kpi--critical">
                <p class="admin-kpi__label">Aset rusak</p>
                <p class="admin-kpi__value"><span x-show="!loading" x-text="number(brokenAssets)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
                <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${percent(brokenAssets, totalAssets)}% dari semua aset`"></p>
            </a>
            <a href="{{ route('complaints.index') }}" class="admin-kpi admin-kpi--warning">
                <p class="admin-kpi__label">Aduan belum selesai</p>
                <p class="admin-kpi__value"><span x-show="!loading" x-text="number(openComplaints)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
                <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${number(data.aduan.baru)} baru, ${number(data.aduan.dikonfirmasi)} dikonfirmasi, ${number(data.aduan.diproses)} diperbaiki`"></p>
            </a>
            <a href="{{ route('complaints.index') }}" class="admin-kpi admin-kpi--good">
                <p class="admin-kpi__label">Aduan selesai</p>
                <p class="admin-kpi__value"><span x-show="!loading" x-text="number(data.aduan.selesai)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
                <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `dari ${number(data.aduan.total)} aduan, ${number(data.aduan.ditolak)} ditolak`"></p>
            </a>
        </div>
    </section>

    @include('dashboard._queue')

    <div class="admin-grid">
        {{-- Kondisi aset: lingkaran untuk semua aset, batang bertumpuk per jenis. Warna selalu disertai label dan angka. --}}
        <section class="admin-card admin-grid__condition" aria-labelledby="kondisi-aset-judul">
            <header class="admin-card__head">
                <h3 id="kondisi-aset-judul" class="admin-card__title">Kondisi aset</h3>
            </header>
            <div class="admin-donut">
                <div class="admin-donut__ring" :style="donutStyle" role="img" :aria-label="`${percent(sumAssets('baik'), totalAssets)}% aset dalam kondisi baik`">
                    <p><strong x-text="loading ? '-' : `${percent(sumAssets('baik'), totalAssets)}%`"></strong><span>kondisi baik</span></p>
                </div>
                <ul class="admin-donut__legend">
                    <template x-for="status in statusMeta" :key="status.key">
                        <li><a :href="`{{ route('assets.index') }}?status=${status.key}`"><i class="admin-swatch" :class="`admin-swatch--${status.key}`" aria-hidden="true"></i><span x-text="status.label"></span><strong x-text="loading ? '-' : number(sumAssets(status.key))"></strong></a></li>
                    </template>
                </ul>
            </div>
            <div class="admin-stack-list">
                <template x-for="row in conditionRows" :key="row.key">
                    <div class="admin-stack">
                        <div class="admin-stack__label"><span x-text="row.label"></span><span class="admin-stack__total" x-text="`${number(row.total)} aset`"></span></div>
                        <div class="admin-stack__bar" role="img" :aria-label="`${row.label}: ${row.segments.map((s) => `${s.label} ${s.value}`).join(', ')}`">
                            <template x-for="segment in row.segments.filter((s) => s.value > 0)" :key="segment.key">
                                <span class="admin-stack__segment" :class="`admin-stack__segment--${segment.key}`" :style="`flex-grow: ${segment.value}`" @mouseenter="tip = `${row.label} ${segment.label.toLowerCase()}: ${number(segment.value)}`" @mouseleave="tip = ''"></span>
                            </template>
                            <span x-show="!loading && row.total === 0" class="admin-stack__empty">Belum ada aset</span>
                        </div>
                    </div>
                </template>
            </div>
            <p class="admin-tip" x-show="tip" x-text="tip" aria-live="polite"></p>
        </section>

        {{-- Tren aduan 6 bulan: satu seri (aduan masuk), tooltip memuat jumlah selesai. --}}
        <section class="admin-card admin-grid__trend" aria-labelledby="tren-aduan-judul">
            <header class="admin-card__head">
                <h3 id="tren-aduan-judul" class="admin-card__title">Aduan masuk, 6 bulan terakhir</h3>
                <p class="admin-card__hint">Sentuh batangnya untuk melihat jumlah yang sudah selesai.</p>
            </header>
            <div class="admin-columns" x-show="!loading && trendMax > 0">
                <div class="admin-columns__grid" aria-hidden="true">
                    <span :data-value="number(trendMax)"></span>
                    <span :data-value="number(Math.round(trendMax / 2))"></span>
                    <span data-value="0"></span>
                </div>
                <div class="admin-columns__plot">
                    <template x-for="(month, index) in data.aduan_trend" :key="month.bulan">
                        <button type="button" class="admin-column" @mouseenter="activeMonth = index" @mouseleave="activeMonth = null" @focus="activeMonth = index" @blur="activeMonth = null" :aria-label="`${monthLabel(month.bulan, true)}: ${month.masuk} aduan masuk, ${month.selesai} selesai`">
                            <span class="admin-column__bar" :style="`height: ${month.masuk ? Math.max((month.masuk / trendMax) * 100, 3) : 0}%`"></span>
                            <span x-show="index === data.aduan_trend.length - 1 && activeMonth === null" class="admin-column__value" :style="{ bottom: `${(month.masuk / trendMax) * 100}%` }" x-text="month.masuk"></span>
                            <span x-show="activeMonth === index" class="admin-column__tooltip" :style="{ bottom: `${(month.masuk / trendMax) * 100}%` }">
                                <strong x-text="monthLabel(month.bulan, true)"></strong>
                                <span x-text="`${month.masuk} masuk`"></span>
                                <span x-text="`${month.selesai} selesai`"></span>
                            </span>
                            <span class="admin-column__label" x-text="monthLabel(month.bulan)"></span>
                        </button>
                    </template>
                </div>
            </div>
            <div x-show="loading" class="admin-skeleton admin-skeleton--chart"></div>
            <p x-cloak x-show="!loading && trendMax === 0" class="admin-empty">Belum ada aduan dalam 6 bulan terakhir.</p>
            <table class="sr-only">
                <caption>Aduan per bulan</caption>
                <thead><tr><th>Bulan</th><th>Masuk</th><th>Selesai</th></tr></thead>
                <tbody>
                    <template x-for="month in data.aduan_trend" :key="month.bulan">
                        <tr><td x-text="monthLabel(month.bulan, true)"></td><td x-text="month.masuk"></td><td x-text="month.selesai"></td></tr>
                    </template>
                </tbody>
            </table>
        </section>

        <section class="admin-card admin-grid__districts" aria-labelledby="wilayah-rusak-judul">
            <header class="admin-card__head">
                <h3 id="wilayah-rusak-judul" class="admin-card__title">Kecamatan paling banyak aset rusak</h3>
            </header>
            <ol class="admin-ranking" x-show="data.kecamatan_rusak.length">
                <template x-for="row in data.kecamatan_rusak" :key="row.kecamatan">
                    <li class="admin-ranking__row">
                        <span class="admin-ranking__name" x-text="row.kecamatan"></span>
                        <span class="admin-ranking__track" aria-hidden="true"><span class="admin-ranking__bar" :style="`width: ${(row.total / data.kecamatan_rusak[0].total) * 100}%`"></span></span>
                        <span class="admin-ranking__value" x-text="number(row.total)"></span>
                    </li>
                </template>
            </ol>
            <p x-cloak x-show="!loading && !data.kecamatan_rusak.length" class="admin-empty">Tidak ada aset berstatus rusak.</p>
        </section>

        <section class="admin-card admin-grid__activity" aria-labelledby="aktivitas-judul">
            <header class="admin-card__head">
                <h3 id="aktivitas-judul" class="admin-card__title">Perubahan status terbaru</h3>
                <a href="{{ route('history.index') }}" class="admin-card__link">Lihat histori</a>
            </header>
            <ul class="admin-activity" x-show="data.activity.length">
                <template x-for="item in data.activity" :key="item.id">
                    <li class="admin-activity__item">
                        <div class="admin-activity__main">
                            <p><strong x-text="item.kode"></strong> <span class="admin-activity__change"><span x-text="statusText(item.status_lama)"></span> ke <span class="admin-status" :class="`admin-status--${item.status_baru}`" x-text="statusText(item.status_baru)"></span></span></p>
                            <p class="admin-activity__meta" x-text="`${item.pengubah || 'Pengguna terhapus'}, ${dateLabel(item.tanggal)}`"></p>
                        </div>
                    </li>
                </template>
            </ul>
            <p x-cloak x-show="!loading && !data.activity.length" class="admin-empty">Belum ada perubahan status aset.</p>
        </section>

        <section class="admin-card admin-grid__complaints" aria-labelledby="kinerja-judul">
            <header class="admin-card__head">
                <h3 id="kinerja-judul" class="admin-card__title">Kinerja penanganan</h3>
                <p class="admin-card__hint">Seberapa cepat aduan warga diselesaikan.</p>
            </header>
            <dl class="dash-performance">
                <div>
                    <dt>Rata-rata sampai selesai</dt>
                    <dd x-text="loadingWork ? '-' : (work.kinerja.rata_hari_selesai !== null ? durationLabel(work.kinerja.rata_hari_selesai) : 'Belum ada')"></dd>
                </div>
                <div>
                    <dt>Selesai bulan ini</dt>
                    <dd x-text="loadingWork ? '-' : `${number(work.kinerja.selesai_bulan_ini)} aduan`"></dd>
                </div>
                <div>
                    <dt>Aduan paling lama menunggu</dt>
                    <dd x-text="loadingWork ? '-' : (work.kinerja.tertua_terbuka_hari !== null ? ageLabel(work.kinerja.tertua_terbuka_hari) : 'Tidak ada')"></dd>
                </div>
            </dl>
        </section>
    </div>
</div>

<script>
function adminOverview() {
    const emptyStatus = () => ({ baik: 0, perbaikan: 0, rusak: 0, total: 0 });
    return {
        ...workOverviewState(),
        loading: true,
        error: '',
        tip: '',
        activeMonth: null,
        statusMeta: [
            { key: 'baik', label: 'Baik' },
            { key: 'perbaikan', label: 'Perbaikan' },
            { key: 'rusak', label: 'Rusak' },
        ],
        data: {
            assets: { lpju: emptyStatus(), rambu: emptyStatus(), apil: emptyStatus(), lain: emptyStatus() },
            aduan: { baru: 0, dikonfirmasi: 0, diproses: 0, selesai: 0, ditolak: 0, total: 0 },
            aduan_trend: [],
            kecamatan_rusak: [],
            activity: [],
        },

        assetTypes: [['lpju', 'LPJU'], ['rambu', 'Rambu'], ['apil', 'APIL'], ['lain', 'Lainnya']],
        sumAssets(field) { return this.assetTypes.reduce((sum, [key]) => sum + (this.data.assets[key]?.[field] ?? 0), 0); },
        get totalAssets() { return this.sumAssets('total'); },
        get brokenAssets() { return this.sumAssets('rusak'); },
        get openComplaints() { return this.data.aduan.baru + this.data.aduan.dikonfirmasi + this.data.aduan.diproses; },
        get ringkasan() {
            const aduan = this.openComplaints ? `Ada ${this.number(this.openComplaints)} aduan warga yang belum selesai` : 'Semua aduan warga sudah ditangani';
            return `${aduan} dan ${this.number(this.brokenAssets)} aset berstatus rusak.`;
        },
        get donutStyle() {
            const baik = this.totalAssets ? (this.sumAssets('baik') / this.totalAssets) * 100 : 0;
            const perbaikan = this.totalAssets ? baik + (this.sumAssets('perbaikan') / this.totalAssets) * 100 : 0;
            return this.totalAssets ? `background: conic-gradient(#0d9488 0 ${baik}%, #f59e0b ${baik}% ${perbaikan}%, #dc2626 ${perbaikan}% 100%)` : '';
        },
        get trendMax() { return Math.max(0, ...this.data.aduan_trend.map((month) => month.masuk)); },
        get conditionRows() {
            // Jenis tambahan dari Master data hanya tampil bila ada asetnya.
            return this.assetTypes.filter(([key]) => key !== 'lain' || this.data.assets.lain.total).map(([key, label]) => ({
                key,
                label,
                total: this.data.assets[key].total,
                segments: this.statusMeta.map((status) => ({ ...status, value: this.data.assets[key][status.key] })),
            }));
        },

        async init() {
            this.loadWork();
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get('/dashboard/admin-data');
                this.data = { ...this.data, ...response.data };
            } catch (error) {
                this.error = 'Ringkasan admin gagal dimuat.';
            } finally {
                this.loading = false;
            }
        },

        number(value) { return Number(value || 0).toLocaleString('id-ID'); },
        percent(part, whole) { return whole ? Math.round((part / whole) * 100) : 0; },
        statusText(status) { return { baik: 'Baik', perbaikan: 'Perbaikan', rusak: 'Rusak' }[status] || 'Belum ada'; },
        monthLabel(value, long = false) {
            const [year, month] = String(value).split('-').map(Number);
            return new Intl.DateTimeFormat('id-ID', long ? { month: 'long', year: 'numeric' } : { month: 'short' }).format(new Date(year, month - 1, 1));
        },
        dateLabel(value) {
            if (!value) return '-';
            return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(value));
        },
    };
}
</script>
