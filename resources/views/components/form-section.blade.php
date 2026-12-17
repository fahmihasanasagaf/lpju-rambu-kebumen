{{--
    Kartu kelompok isian di form dan halaman detail aset: gambar, judul, keterangan singkat, lalu isinya.

    <x-form-section icon="lokasi" judul="Titik lokasi" keterangan="Klik peta di lokasi aset.">...</x-form-section>
    icon: lokasi | data | anggaran | foto | histori
--}}
@props(['icon', 'judul', 'keterangan' => null])

@php($gambar = [
    'lokasi' => 'M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
    'data' => 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01',
    'anggaran' => 'M5 6.5h14a1 1 0 0 1 1 1V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7.5a1 1 0 0 1 1-1ZM4 11h16M8 4v4m8-4v4',
    'foto' => 'M4.5 8h3L9 5.5h6L16.5 8h3a1 1 0 0 1 1 1v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Zm7.5 8.5a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z',
    'histori' => 'M12 7.5V12l3 2m5.5-2a8.5 8.5 0 1 1-17 0 8.5 8.5 0 0 1 17 0Z',
][$icon])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6']) }}>
    <div class="mb-5 flex items-center gap-3">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-navy-900 text-white">
            <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $gambar }}"/></svg>
        </span>
        <div>
            <h3 class="font-semibold text-navy-900">{{ $judul }}</h3>
            @if ($keterangan)
                <p class="text-xs text-slate-600">{{ $keterangan }}</p>
            @endif
        </div>
    </div>
    {{ $slot }}
</section>
