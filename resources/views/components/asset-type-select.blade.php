{{--
    Pilihan jenis aset di kanan judul halaman Data Aset; memilih jenis lain membuka daftarnya.

    <x-asset-type-select current="lpju" />   jenis tambahan: current="lain-{id}", daftar semua jenis: current="semua"
--}}
@props(['current'])

@once
    <script>
        // Pesan hasil "Tambah per ruas jalan" (berisi jumlah dan rentang kode per jenis aset) dibawa lewat sessionStorage, sekali tampil.
        window.takeBatchNotice = () => {
            try {
                const message = sessionStorage.getItem('asset-batch-notice');
                sessionStorage.removeItem('asset-batch-notice');
                return message || 'Aset berhasil ditambahkan.';
            } catch (e) {
                return 'Aset berhasil ditambahkan.';
            }
        };
    </script>
@endonce

@php
    // Jenis bawaan membuka /assets/{jenis}; jenis tambahan dari Master data membuka /assets/lain/{id}.
    $pilihanJenis = collect([['value' => 'semua', 'label' => 'Semua jenis aset', 'url' => route('assets.index')]])
        ->concat(collect(config('aset.label'))->map(fn ($label, $key) => ['value' => $key, 'label' => $label, 'url' => "/assets/{$key}"])->values())
        ->concat(\App\Models\JenisAset::orderBy('nama')->get()->map(fn ($jenis) => ['value' => "lain-{$jenis->id}", 'label' => $jenis->nama, 'url' => route('assets.lain.index', $jenis)]));
@endphp
<div x-data="{ jenisAset: @js($current), pilihanJenis: @js($pilihanJenis) }"
     x-init="$watch('jenisAset', (jenis) => { const pilihan = pilihanJenis.find((item) => item.value === jenis); if (pilihan && jenis !== @js($current)) window.location.href = pilihan.url; })"
     class="relative z-30 w-full sm:w-52">
    <x-searchable-select id="jenis-aset" label="Jenis aset" model="jenisAset" options="pilihanJenis" placeholder="Pilih jenis aset..." :clearable="false" />
</div>
