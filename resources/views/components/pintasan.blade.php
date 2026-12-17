{{--
    Tombol besar bergambar: ikon, judul, dan penjelasan singkat. Dipakai di dashboard dan halaman Data Aset, di dalam .dash-shortcuts.
    Dengan href menjadi tautan, tanpa href menjadi tombol.

    <x-pintasan icon="titik" judul="Ambil titik" ket="Isi lokasi yang kosong" href="..." />
    icon: nama di x-ikon.
--}}
@props(['icon', 'judul', 'ket', 'href' => null])

@php($tag = $href !== null || $attributes->has(':href') ? 'a' : 'button')

<{{ $tag }} @if ($href !== null) href="{{ $href }}" @elseif ($tag === 'button') type="button" @endif {{ $attributes->class('dash-shortcut') }}>
    <span class="dash-shortcut__icon"><x-ikon :nama="$icon" /></span>
    <span class="dash-shortcut__title">{{ $judul }}</span>
    <span class="dash-shortcut__hint">{{ $ket }}</span>
</{{ $tag }}>
