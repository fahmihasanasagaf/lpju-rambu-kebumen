{{--
    Tombol pekerjaan: ikon kecil dan nama; ket tampil saat disorot. Dipakai di dashboard dan halaman Data Aset, di dalam .dash-shortcuts.
    Dengan href menjadi tautan, tanpa href menjadi tombol.

    <x-pintasan icon="titik" judul="Ambil titik" ket="Isi lokasi yang kosong" href="..." />
    icon: nama di x-ikon. utama: tombol gelap untuk pekerjaan yang paling sering.
--}}
@props(['icon', 'judul', 'ket', 'href' => null, 'utama' => false])

@php($tag = $href !== null || $attributes->has(':href') ? 'a' : 'button')

<{{ $tag }} @if ($href !== null) href="{{ $href }}" @elseif ($tag === 'button') type="button" @endif title="{{ $ket }}" {{ $attributes->class(['dash-shortcut', 'dash-shortcut--utama' => $utama]) }}>
    <x-ikon :nama="$icon" class="h-5 w-5 shrink-0" />{{ $judul }}
</{{ $tag }}>
