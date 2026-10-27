<div x-data="adminOverview()" x-init="init()" class="admin-dashboard">
    <section class="admin-hero" aria-labelledby="admin-hero-title">
        <div>
            <span class="admin-hero__badge">Admin</span>
            <h2 id="admin-hero-title" class="admin-hero__title">Pusat kendali, <span x-text="$store.auth.user?.name || '{{ auth()->user()?->name }}'">{{ auth()->user()?->name }}</span></h2>
            <p class="admin-hero__lead">Kondisi aset, alur aduan, dan aktivitas petugas di seluruh Kabupaten Kebumen. Data per {{ now()->locale('id')->translatedFormat('d F Y') }}.</p>
        </div>
        <nav class="admin-hero__actions" aria-label="Aksi cepat admin">
            <a href="{{ route('complaints.index') }}" class="admin-action admin-action--primary">Kelola aduan</a>
            <a href="{{ route('reports.index') }}" class="admin-action">Laporan</a>
            <a href="{{ route('users.create') }}" class="admin-action">Tambah pengguna</a>
        </nav>
    </section>

    <div x-cloak x-show="error" role="alert" class="admin-alert">
        <span x-text="error"></span>
        <button type="button" @click="init()" class="admin-alert__retry">Coba lagi</button>
    </div>

    <section class="admin-kpis" aria-label="Indikator utama">
        <article class="admin-kpi">
            <p class="admin-kpi__label">Total aset</p>
            <p class="admin-kpi__value"><span x-show="!loading" x-text="number(totalAssets)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${number(data.assets.lpju.total)} LPJU, ${number(data.assets.rambu.total)} rambu`"></p>
        </article>
        <article class="admin-kpi admin-kpi--critical">
            <p class="admin-kpi__label">Aset rusak</p>
            <p class="admin-kpi__value"><span x-show="!loading" x-text="number(brokenAssets)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${percent(brokenAssets, totalAssets)}% dari seluruh aset`"></p>
        </article>
        <article class="admin-kpi admin-kpi--warning">
            <p class="admin-kpi__label">Aduan perlu ditindak</p>
            <p class="admin-kpi__value"><span x-show="!loading" x-text="number(openComplaints)"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${number(data.aduan.baru)} baru, ${number(data.aduan.dikonfirmasi)} dikonfirmasi, ${number(data.aduan.diproses)} diproses`"></p>
        </article>
        <article class="admin-kpi admin-kpi--good">
            <p class="admin-kpi__label">Aduan selesai</p>
            <p class="admin-kpi__value"><span x-show="!loading" x-text="`${percent(data.aduan.selesai, data.aduan.total)}%`"></span><span x-show="loading" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loading ? 'Memuat...' : `${number(data.aduan.selesai)} dari ${number(data.aduan.total)} aduan`"></p>
        </article>
    </section>

    <div class="admin-grid">
        {{-- Kondisi aset: bar bertumpuk per jenis, warna status + label teks + angka. --}}
        <section class="admin-card admin-grid__condition" aria-labelledby="kondisi-aset-judul">
            <header class="admin-card__head">
                <h3 id="kondisi-aset-judul" class="admin-card__title">Kondisi aset</h3>
                <p class="admin-card__hint">Jumlah aset per status, per jenis.</p>
            </header>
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
            <ul class="admin-legend" aria-label="Keterangan status aset">
                <template x-for="status in statusMeta" :key="status.key">
                    <li><i class="admin-swatch" :class="`admin-swatch--${status.key}`" aria-hidden="true"></i><span x-text="status.label"></span><strong x-text="number(data.assets.lpju[status.key] + data.assets.rambu[status.key])"></strong></li>
                </template>
            </ul>
            <p class="admin-tip" x-show="tip" x-text="tip" aria-live="polite"></p>
        </section>

        {{-- Tren aduan 6 bulan: satu seri (aduan masuk), tooltip memuat jumlah selesai. --}}
        <section class="admin-card admin-grid__trend" aria-labelledby="tren-aduan-judul">
            <header class="admin-card__head">
                <h3 id="tren-aduan-judul" class="admin-card__title">Aduan masuk, 6 bulan terakhir</h3>
                <p class="admin-card__hint">Arahkan kursor ke batang untuk melihat jumlah yang sudah selesai.</p>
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
                            <span x-show="index === data.aduan_trend.length - 1 && activeMonth === null" class="admin-column__value" :style="`bottom: ${(month.masuk / trendMax) * 100}%`" x-text="month.masuk"></span>
                            <span x-show="activeMonth === index" class="admin-column__tooltip" :style="`bottom: ${(month.masuk / trendMax) * 100}%`">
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

        <section class="admin-card admin-grid__pipeline" aria-labelledby="alur-aduan-judul">
            <header class="admin-card__head">
                <h3 id="alur-aduan-judul" class="admin-card__title">Alur aduan</h3>
                <a href="{{ route('complaints.index') }}" class="admin-card__link">Buka daftar</a>
            </header>
            <ol class="admin-pipeline">
                <li class="admin-pipeline__step admin-pipeline__step--baru"><span class="admin-pipeline__label">Baru</span><strong x-text="loading ? '-' : number(data.aduan.baru)"></strong></li>
                <li class="admin-pipeline__step admin-pipeline__step--dikonfirmasi"><span class="admin-pipeline__label">Dikonfirmasi</span><strong x-text="loading ? '-' : number(data.aduan.dikonfirmasi)"></strong></li>
                <li class="admin-pipeline__step admin-pipeline__step--diproses"><span class="admin-pipeline__label">Diproses</span><strong x-text="loading ? '-' : number(data.aduan.diproses)"></strong></li>
                <li class="admin-pipeline__step admin-pipeline__step--selesai"><span class="admin-pipeline__label">Selesai</span><strong x-text="loading ? '-' : number(data.aduan.selesai)"></strong></li>
            </ol>
            <p class="admin-pipeline__rejected" x-text="loading ? '' : `${number(data.aduan.ditolak)} aduan ditolak`"></p>
        </section>

        <section class="admin-card admin-grid__districts" aria-labelledby="wilayah-rusak-judul">
            <header class="admin-card__head">
                <h3 id="wilayah-rusak-judul" class="admin-card__title">Kecamatan dengan aset rusak terbanyak</h3>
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

        <section class="admin-card admin-grid__team" aria-labelledby="tim-judul">
            <header class="admin-card__head">
                <h3 id="tim-judul" class="admin-card__title">Tim pengelola</h3>
                <a href="{{ route('users.index') }}" class="admin-card__link">Kelola</a>
            </header>
            <dl class="admin-team">
                <div><dt>Admin</dt><dd x-text="loading ? '-' : number(data.users.admin)"></dd></div>
                <div><dt>Operator</dt><dd x-text="loading ? '-' : number(data.users.operator)"></dd></div>
            </dl>
            <p class="admin-card__hint">Reset kata sandi dan atur peran pengguna dari menu Pengguna.</p>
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

        <section x-data="dashboardComplaints()" x-init="init()" class="admin-card admin-grid__complaints" aria-labelledby="aduan-terbaru-judul">
            <header class="admin-card__head">
                <h3 id="aduan-terbaru-judul" class="admin-card__title">Aduan terbaru</h3>
                <a href="{{ route('complaints.index') }}" class="admin-card__link">Lihat semua</a>
            </header>
            <ul class="admin-activity" x-show="items.length">
                <template x-for="item in items" :key="item.id">
                    <li class="admin-activity__item">
                        <div class="admin-activity__main">
                            <p><a :href="`{{ url('/complaints') }}/${item.id}`" class="admin-activity__link" x-text="code(item)"></a></p>
                            <p class="admin-activity__meta" x-text="`${item.alamat_kejadian || item.aset?.alamat || '-'}, ${item.tanggal_aduan || '-'}`"></p>
                        </div>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="statusClass(item.status_aduan)" x-text="item.status_aduan"></span>
                    </li>
                </template>
            </ul>
            <p x-cloak x-show="!loading && !items.length" class="admin-empty">Belum ada aduan.</p>
        </section>
    </div>
</div>

<script>
function adminOverview() {
    const emptyStatus = () => ({ baik: 0, perbaikan: 0, rusak: 0, total: 0 });
    return {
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
            assets: { lpju: emptyStatus(), rambu: emptyStatus() },
            aduan: { baru: 0, dikonfirmasi: 0, diproses: 0, selesai: 0, ditolak: 0, total: 0 },
            aduan_trend: [],
            kecamatan_rusak: [],
            activity: [],
            users: { admin: 0, operator: 0 },
        },

        get totalAssets() { return this.data.assets.lpju.total + this.data.assets.rambu.total; },
        get brokenAssets() { return this.data.assets.lpju.rusak + this.data.assets.rambu.rusak; },
        get openComplaints() { return this.data.aduan.baru + this.data.aduan.dikonfirmasi + this.data.aduan.diproses; },
        get trendMax() { return Math.max(0, ...this.data.aduan_trend.map((month) => month.masuk)); },
        get conditionRows() {
            return [['lpju', 'LPJU'], ['rambu', 'Rambu']].map(([key, label]) => ({
                key,
                label,
                total: this.data.assets[key].total,
                segments: this.statusMeta.map((status) => ({ ...status, value: this.data.assets[key][status.key] })),
            }));
        },

        async init() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get(`${dashboardApiBase}/admin/overview`);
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
