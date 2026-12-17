{{--
    Tab jenis aset di bawah judul halaman Data Aset; memilih jenis lain membuka daftarnya.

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
    $pilihanJenis = collect([['value' => 'semua', 'label' => 'Semua', 'url' => route('assets.index')]])
        ->concat(collect(config('aset.label'))->map(fn ($label, $key) => ['value' => $key, 'label' => $label, 'url' => "/assets/{$key}"])->values())
        ->concat(\App\Models\JenisAset::orderBy('nama')->get()->map(fn ($jenis) => ['value' => "lain-{$jenis->id}", 'label' => $jenis->nama, 'url' => route('assets.lain.index', $jenis)]));
@endphp
<nav class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="Jenis aset">
    @foreach ($pilihanJenis as $pilihan)
        <a href="{{ $pilihan['url'] }}" @if ($pilihan['value'] === $current) aria-current="page" @endif
           class="inline-flex min-h-10 shrink-0 items-center rounded-full border px-4 text-sm font-semibold transition-colors {{ $pilihan['value'] === $current ? 'border-navy-900 bg-navy-900 text-white' : 'border-border bg-white text-slate-700 hover:bg-slate-100' }}">{{ $pilihan['label'] }}</a>
    @endforeach
</nav>
