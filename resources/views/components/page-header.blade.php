{{--
    Judul halaman panel internal: keterangan kecil, judul, dan tombol aksi di kanan (slot).

    <x-page-header eyebrow="Kelola data acuan" title="Master data"><a ...>Tambah</a></x-page-header>
--}}
@props([
    'eyebrow' => null,
    'title',
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end']) }}>
    <div>
        @if ($eyebrow)
            <p class="text-sm text-slate-600">{{ $eyebrow }}</p>
        @endif
        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 sm:text-3xl">{{ $title }}</h2>
    </div>
    @if (trim($slot) !== '')
        <div class="flex flex-wrap items-end gap-2">{{ $slot }}</div>
    @endif
</div>
