{{--
    Kartu kelompok isian di form dan halaman detail aset: gambar, judul, keterangan singkat, lalu isinya.

    <x-form-section icon="lokasi" judul="Titik lokasi" keterangan="Klik peta di lokasi aset.">...</x-form-section>
    icon: nama di x-ikon; boleh tidak diisi.
--}}
@props(['judul', 'icon' => null, 'keterangan' => null])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6']) }}>
    <div class="mb-5 flex items-center gap-3">
        @if ($icon)
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-navy-900 text-white">
                <x-ikon :nama="$icon" class="h-5 w-5" />
            </span>
        @endif
        <div>
            <h3 class="font-semibold text-navy-900">{{ $judul }}</h3>
            @if ($keterangan)
                <p class="mt-0.5 text-sm text-slate-600">{{ $keterangan }}</p>
            @endif
        </div>
    </div>
    {{ $slot }}
</section>
