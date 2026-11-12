<div x-data="operatorDashboard()" x-init="loadWork()" class="admin-dashboard">
    <section class="admin-hero admin-hero--operator" aria-labelledby="operator-hero-title">
        <div>
            <span class="admin-hero__badge">Operator</span>
            <h2 id="operator-hero-title" class="admin-hero__title">Selamat bekerja, <span x-text="$store.auth.user?.name || '{{ auth()->user()?->name }}'">{{ auth()->user()?->name }}</span></h2>
            <p class="admin-hero__lead" x-text="loadingWork ? 'Memuat ringkasan kerja hari ini...' : workSummary">Memuat ringkasan kerja hari ini...</p>
        </div>
        <nav class="admin-hero__actions" aria-label="Aksi cepat operator">
            <a href="{{ route('complaints.index') }}" class="admin-action admin-action--primary">Tindak lanjuti aduan</a>
            <a href="{{ route('assets.lpju.create') }}" class="admin-action">Tambah LPJU</a>
            <a href="{{ route('assets.rambu.create') }}" class="admin-action">Tambah rambu</a>
            <a href="{{ route('assets.apil.create') }}" class="admin-action">Tambah APIL</a>
        </nav>
    </section>

    <div x-cloak x-show="workError" role="alert" class="admin-alert">
        <span x-text="workError"></span>
        <button type="button" @click="loadWork()" class="admin-alert__retry">Coba lagi</button>
    </div>

    <section class="admin-kpis" aria-label="Indikator kerja">
        <article class="admin-kpi admin-kpi--critical">
            <p class="admin-kpi__label">Perlu dikonfirmasi</p>
            <p class="admin-kpi__value"><span x-show="!loadingWork" x-text="number(work.aduan.baru)"></span><span x-show="loadingWork" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loadingWork ? 'Memuat...' : (work.kinerja.tertua_terbuka_hari !== null ? `Aduan terbuka tertua ${ageLabel(work.kinerja.tertua_terbuka_hari).toLowerCase()}` : 'Tidak ada aduan terbuka')"></p>
        </article>
        <article class="admin-kpi admin-kpi--warning">
            <p class="admin-kpi__label">Dalam penanganan</p>
            <p class="admin-kpi__value"><span x-show="!loadingWork" x-text="number(work.aduan.dikonfirmasi + work.aduan.diproses)"></span><span x-show="loadingWork" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loadingWork ? 'Memuat...' : `${number(work.aduan.dikonfirmasi)} siap diperbaiki, ${number(work.aduan.diproses)} sedang diperbaiki`"></p>
        </article>
        <article class="admin-kpi admin-kpi--critical">
            <p class="admin-kpi__label">Aset rusak</p>
            <p class="admin-kpi__value"><span x-show="!loadingWork" x-text="number(work.assets.rusak)"></span><span x-show="loadingWork" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loadingWork ? 'Memuat...' : `${number(work.assets.perbaikan)} dalam perbaikan, dari ${number(work.assets.total)} aset`"></p>
        </article>
        <article class="admin-kpi admin-kpi--good">
            <p class="admin-kpi__label">Selesai bulan ini</p>
            <p class="admin-kpi__value"><span x-show="!loadingWork" x-text="number(work.kinerja.selesai_bulan_ini)"></span><span x-show="loadingWork" class="admin-skeleton admin-skeleton--value"></span></p>
            <p class="admin-kpi__meta" x-text="loadingWork ? 'Memuat...' : (work.kinerja.rata_hari_selesai !== null ? `Rata-rata selesai ${durationLabel(work.kinerja.rata_hari_selesai)}` : 'Belum ada aduan selesai')"></p>
        </article>
    </section>

    @include('dashboard._queue')

    <div class="admin-grid">
        <section class="admin-card dash-grid__attention" aria-labelledby="perlu-perhatian-judul">
            <header class="admin-card__head">
                <h3 id="perlu-perhatian-judul" class="admin-card__title">Aset perlu perhatian</h3>
                <a href="{{ route('assets.map') }}" class="admin-card__link">Buka peta</a>
                <p class="admin-card__hint">Aset rusak dan dalam perbaikan, yang paling lama tidak berubah status di atas.</p>
            </header>
            <ul class="dash-attention" x-show="work.perlu_perhatian.length">
                <template x-for="asset in work.perlu_perhatian" :key="`${asset.jenis}-${asset.id}`">
                    <li class="dash-attention__row">
                        <span class="admin-status" :class="`admin-status--${asset.status}`" x-text="statusText(asset.status)"></span>
                        <div class="dash-attention__main">
                            <p class="dash-attention__code" x-text="asset.kode"></p>
                            <p class="dash-attention__address" x-text="asset.alamat || '-'"></p>
                        </div>
                        <span class="dash-attention__age" x-text="ageLabel(asset.hari)"></span>
                        <a :href="assetEditUrl(asset)" class="dash-attention__action" :aria-label="`Perbarui ${asset.kode}`">Perbarui</a>
                    </li>
                </template>
            </ul>
            <p x-cloak x-show="!loadingWork && !work.perlu_perhatian.length" class="admin-empty">Semua aset dalam kondisi baik.</p>
        </section>

        <section class="admin-card dash-grid__activity" aria-labelledby="aktivitas-saya-judul">
            <header class="admin-card__head">
                <h3 id="aktivitas-saya-judul" class="admin-card__title">Aktivitas saya</h3>
                <a href="{{ route('history.index') }}" class="admin-card__link">Histori</a>
            </header>
            <ol class="dash-timeline" x-show="work.aktivitas_saya.length">
                <template x-for="(entry, index) in work.aktivitas_saya" :key="index">
                    <li class="dash-timeline__item">
                        <p><strong x-text="entry.kode"></strong> <span class="dash-timeline__change" x-text="`${statusText(entry.dari)} ke ${statusText(entry.ke)}`"></span></p>
                        <p class="dash-timeline__time" x-text="dateLabel(entry.waktu)"></p>
                    </li>
                </template>
            </ol>
            <p x-cloak x-show="!loadingWork && !work.aktivitas_saya.length" class="admin-empty">Belum ada perubahan yang Anda buat.</p>
        </section>
    </div>
</div>

<script>
function operatorDashboard() {
    return {
        ...workOverviewState(),
        get workSummary() {
            const waiting = this.work.aduan.baru + this.work.aduan.dikonfirmasi + this.work.aduan.diproses;
            const attention = this.work.assets.rusak + this.work.assets.perbaikan;
            if (!waiting && !attention) return 'Tidak ada aduan yang menunggu dan semua aset dalam kondisi baik.';
            return `${this.number(waiting)} aduan menunggu tindakan dan ${this.number(attention)} aset perlu perhatian hari ini.`;
        },
    };
}
</script>
