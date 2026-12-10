<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Status Aduan - LPJU &amp; Rambu Kabupaten Kebumen</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="complaint-page">
    <header class="complaint-topbar">
        <div class="complaint-topbar__inner">
            <a href="{{ route('home') }}" class="complaint-brand" aria-label="Beranda LPJU dan Rambu Kabupaten Kebumen">
                <img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen" class="complaint-brand__logo">
                <img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Disperkimhub Kebumen" class="complaint-brand__logo">
                <span class="complaint-brand__text"><strong>LPJU &amp; Rambu</strong><small>Kabupaten Kebumen</small></span>
            </a>
            <div class="flex items-center">
                <a href="{{ route('home') }}" class="complaint-topbar__link">Kembali ke beranda</a>
                <a href="{{ route('complaints.create') }}" class="complaint-topbar__link">Kirim aduan</a>
            </div>
        </div>
    </header>

    <main class="complaint-main track-main" x-data="complaintTrack()" x-init="init()">
        <div class="complaint-intro">
            <h1 class="complaint-title">Cek status aduan</h1>
            <p class="complaint-lead">Masukkan nomor aduan yang Anda terima setelah melapor untuk melihat sampai mana penanganannya.</p>
        </div>

        <form class="track-search" @submit.prevent="lookup()" novalidate>
            <label for="kode-aduan" class="field-label">Nomor aduan</label>
            <div class="track-search__row">
                <input id="kode-aduan" x-model="kode" type="text" inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Contoh: ADUAN-000123" class="field-input track-search__input" :aria-invalid="Boolean(error)" aria-describedby="kode-aduan-pesan">
                <button type="submit" class="complaint-button" :disabled="loading" x-text="loading ? 'Mencari...' : 'Cek status'">Cek status</button>
            </div>
            <p id="kode-aduan-pesan" x-cloak x-show="error" role="alert" class="field-error" x-text="error"></p>
        </form>

        <section x-cloak x-show="result" class="track-result" aria-live="polite" aria-labelledby="hasil-aduan">
            <header class="track-result__head">
                <div>
                    <p class="track-result__eyebrow">Nomor aduan</p>
                    <h2 id="hasil-aduan" class="track-result__code" x-text="result?.kode">Hasil aduan</h2>
                </div>
                <span class="track-badge" :class="`track-badge--${result?.status}`" x-text="statusLabel(result?.status)"></span>
            </header>

            <p class="track-result__summary" x-text="statusSummary(result?.status)"></p>

            <dl class="track-facts">
                <div><dt>Jenis masalah</dt><dd x-text="categoryLabel(result?.kategori)"></dd></div>
                <div><dt>Dilaporkan</dt><dd x-text="dateLabel(result?.tanggal_aduan)"></dd></div>
                <div class="track-facts__wide" x-show="result?.aset"><dt>Aset</dt><dd><span x-text="result?.aset?.kode"></span><span class="track-facts__muted" x-text="assetPlace(result?.aset)"></span></dd></div>
            </dl>

            <ol class="track-steps" aria-label="Tahapan penanganan">
                <template x-for="(step, index) in steps" :key="`${result.kode}-${step.status}`">
                    <li class="track-step" :style="`--step: ${index}`" :class="[`track-step--${step.state}`, step.status === 'ditolak' ? 'track-step--ditolak' : '', step.state === 'current' && !['selesai', 'ditolak'].includes(step.status) ? 'track-step--live' : '']" :aria-current="step.state === 'current' ? 'step' : null">
                        <span class="track-step__dot" aria-hidden="true"></span>
                        <div>
                            <p class="track-step__title" x-text="statusLabel(step.status)"></p>
                            <p class="track-step__time" x-text="step.waktu ? dateTimeLabel(step.waktu) : (step.state === 'skipped' ? 'Dilewati' : 'Menunggu')"></p>
                        </div>
                    </li>
                </template>
            </ol>
        </section>
    </main>

<script>
function complaintTrack() {
    const labels = { baru: 'Diterima', dikonfirmasi: 'Dikonfirmasi petugas', diproses: 'Sedang diperbaiki', selesai: 'Selesai', ditolak: 'Ditutup' };
    const summaries = {
        baru: 'Aduan Anda sudah kami terima dan menunggu pemeriksaan petugas.',
        dikonfirmasi: 'Petugas sudah memastikan kerusakan dan menjadwalkan perbaikan.',
        diproses: 'Perbaikan sedang dikerjakan oleh petugas.',
        selesai: 'Perbaikan sudah selesai. Terima kasih telah melapor.',
        ditolak: 'Aduan ditutup tanpa perbaikan setelah diperiksa petugas.',
    };
    const mainPath = ['baru', 'dikonfirmasi', 'diproses', 'selesai'];

    return {
        kode: '',
        loading: false,
        error: '',
        result: null,
        init() {
            this.kode = new URLSearchParams(window.location.search).get('kode') || '';
            if (this.kode) this.lookup();
        },
        async lookup() {
            const kode = this.kode.trim().toUpperCase();
            this.error = '';
            if (!/^(ADUAN-?)?\d{1,10}$/.test(kode)) {
                this.error = 'Format nomor aduan seperti ADUAN-000123.';
                return;
            }
            this.loading = true;
            try {
                const { data } = await window.axios.get(`/aduan/status/${encodeURIComponent(kode)}`);
                this.result = data;
                this.kode = data.kode;
                window.history.replaceState(null, '', `?kode=${encodeURIComponent(data.kode)}`);
            } catch (error) {
                this.result = null;
                this.error = error.response?.status === 429
                    ? 'Terlalu banyak pencarian. Coba lagi dalam satu menit.'
                    : error.response?.data?.message || 'Status aduan gagal dimuat. Periksa koneksi lalu coba lagi.';
            } finally {
                this.loading = false;
            }
        },
        get steps() {
            if (!this.result) return [];
            const reached = new Map(this.result.tahapan.map((step) => [step.status, step.waktu]));
            const path = this.result.status === 'ditolak'
                ? [...mainPath.filter((status) => reached.has(status)), 'ditolak']
                : mainPath;
            const currentIndex = path.indexOf(this.result.status);
            return path.map((status, index) => ({
                status,
                waktu: reached.get(status) || null,
                state: index === currentIndex ? 'current' : index < currentIndex ? (reached.has(status) ? 'done' : 'skipped') : 'pending',
            }));
        },
        statusLabel(status) { return labels[status] || status || '-'; },
        statusSummary(status) { return summaries[status] || ''; },
        categoryLabel(value) {
            return { lampu_mati: 'Lampu mati', kerusakan_fisik: 'Kerusakan fisik', rambu_tidak_jelas: 'Rambu tidak jelas', lainnya: 'Lainnya' }[value] || 'Lainnya';
        },
        assetPlace(aset) {
            if (!aset) return '';
            return [aset.alamat, aset.kecamatan ? `Kec. ${aset.kecamatan}` : null].filter(Boolean).join(', ');
        },
        dateLabel(value) {
            return value ? new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-';
        },
        dateTimeLabel(value) {
            return new Date(value).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        },
    };
}
</script>
</body>
</html>
