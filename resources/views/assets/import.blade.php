@extends('layouts.app')
@section('title', 'Import Aset dari Excel')
@section('page-title', 'Import aset dari Excel')
@section('content')
{{-- Unduh template, isi di Excel, lalu unggah. Semua baris diperiksa dulu; satu baris salah = tidak ada yang disimpan. --}}
<div x-data="assetImport(@js($kolom))" x-cloak>
    <x-page-header eyebrow="Tambah atau perbarui banyak LPJU, rambu, dan APIL dari satu file" title="Import aset dari Excel">
        <button type="button" @click="downloadTemplate()" class="action-button">Unduh template Excel</button>
    </x-page-header>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-navy-900">Unggah file</h3>
            <p class="mt-1 text-sm text-slate-600">File Excel (.xlsx) dengan kolom sesuai template, maksimal {{ number_format($maxBaris, 0, ',', '.') }} baris dan 2 MB.</p>
            <form @submit.prevent="submit()" class="mt-5 space-y-4" novalidate>
                <div>
                    <label for="import-file" class="field-label">File Excel <span class="text-red-500">*</span></label>
                    <input id="import-file" x-ref="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" @change="fileName = $event.target.files[0]?.name || ''; error = ''; rowErrors = []" class="field-input file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium">
                </div>
                <button type="submit" :disabled="saving || !fileName" class="action-button-primary disabled:cursor-not-allowed disabled:opacity-50" x-text="saving ? 'Memeriksa dan menyimpan...' : 'Import'">Import</button>
            </form>

            <x-alert message="error" class="mt-5" />
            <div x-show="rowErrors.length" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                <p class="font-semibold">Tidak ada data yang disimpan. Perbaiki baris berikut di file Excel, lalu unggah lagi:</p>
                <ul class="mt-2 max-h-80 list-disc space-y-1 overflow-y-auto pl-5">
                    <template x-for="pesan in rowErrors" :key="pesan"><li x-text="pesan"></li></template>
                </ul>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 text-sm text-slate-600 shadow-sm sm:p-6">
            <h3 class="font-semibold text-navy-900">Cara mengisi template</h3>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>Baris pertama adalah judul kolom, jangan diubah. Data mulai baris kedua, satu baris satu aset.</li>
                <li><strong>Wajib diisi:</strong> Jenis aset, Kecamatan, Desa, Alamat, serta Kategori bila jenis aset itu punya kategori.</li>
                <li><strong>Jenis aset:</strong> {{ implode(', ', config('aset.label')) }}.</li>
                @foreach ($kategori as $jenis => $pilihan)
                    @if ($pilihan !== [])
                        <li><strong>Kategori {{ config('aset.label')[$jenis] }}:</strong> {{ implode(', ', $pilihan) }}.</li>
                    @endif
                @endforeach
                <li><strong>Kecamatan dan Desa:</strong> tulis sesuai nama di Master data (huruf besar/kecil bebas).</li>
                <li><strong>Sumber dana</strong> boleh kosong dan bisa dilengkapi nanti lewat ubah aset. Pilihan: {{ implode(', ', $sumberDana) }}.</li>
                <li><strong>Latitude dan Longitude</strong> boleh kosong, tapi aset tanpa koordinat tidak tampil di peta. Contoh: -7.6681 dan 109.6525.</li>
                <li><strong>Tahun anggaran:</strong> 4 angka, misalnya 2025. <strong>Tanggal:</strong> format tanggal Excel, atau 2025-07-15 / 15/07/2025.</li>
                <li><strong>Kondisi:</strong> Baik, Rusak, atau Perbaikan. Kosong berarti Baik.</li>
                <li><strong>Ruas jalan</strong> boleh kosong, misalnya Jalan Pemuda. Alamat tetap diisi patokan lokasinya.</li>
                <li><strong>Kewenangan</strong> boleh kosong. Pilihan: {{ implode(', ', config('aset.kewenangan')) }}.</li>
                <li>Kode QR dibuat otomatis. Foto ditambahkan lewat halaman ubah aset.</li>
                <li><strong>Memperbaiki data yang sudah ada:</strong> di Data Aset, saring lalu klik <strong>Unduh Excel</strong>. Perbaiki isinya di Excel, lalu unggah di sini. Baris yang punya <strong>Kode</strong> memperbarui aset itu; jangan ubah Kode-nya. Kondisi Perbaikan tetap diubah lewat halaman ubah aset karena perlu penanggung jawab.</li>
            </ul>
        </section>
    </div>
</div>
<script>
function assetImport(kolom) {
    return {
        fileName: '',
        saving: false,
        error: '',
        rowErrors: [],
        downloadTemplate() {
            const sheet = { sheetName: 'Data aset', rows: [kolom.map((value) => ({ value, style: 'header' }))], widths: kolom.map((judul) => (judul === 'Alamat' ? 40 : 18)) };
            const blob = new Blob([window.buildXlsx(sheet)], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'template-import-aset.xlsx';
            link.click();
            URL.revokeObjectURL(url);
        },
        async submit() {
            const file = this.$refs.file.files[0];
            if (!file || this.saving) return;
            this.saving = true;
            this.error = '';
            this.rowErrors = [];
            const body = new FormData();
            body.append('file', file);
            try {
                const response = await window.axios.post('/assets/import', body);
                try { sessionStorage.setItem('asset-batch-notice', response.data.message); } catch (e) { /* pesan umum dipakai bila penyimpanan diblokir */ }
                window.location.href = response.data.redirect;
            } catch (e) {
                const errors = e.response?.data?.errors || {};
                this.rowErrors = errors.baris || [];
                this.error = this.rowErrors.length ? '' : (errors.file?.[0] || e.response?.data?.message || 'Import gagal. Coba lagi.');
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endsection
