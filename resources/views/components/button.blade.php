{{--
    Tombol panel internal. Dengan href menjadi tautan (<a>), tanpa href menjadi <button type="button">.
    Atribut Alpine diteruskan; binding berawalan titik dua ditulis dengan dua titik dua (::href, ::disabled).

    <x-button variant="primary" type="submit">Simpan</x-button>
    <x-button href="{{ route('assets.index') }}">Kembali</x-button>
    <x-button icon="hapus" @click="hapus(item)">Hapus</x-button>

    variant: default | primary | link | link-danger
    icon: detail | edit | hapus, tombol aksi di tabel; teksnya menjadi keterangan saat disorot dan dibaca pembaca layar.
--}}
@props([
    'variant' => 'default',
    'href' => null,
    'icon' => null,
])

@php
    $class = [
        'default' => 'action-button',
        'primary' => 'action-button-primary disabled:opacity-60',
        'link' => 'action-link',
        'link-danger' => 'action-link text-red-600',
    ][$variant];

    $gambar = $icon ? [
        'detail' => 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Zm9.5 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'edit' => 'm4 20 .9-4L16.2 4.7a1.8 1.8 0 0 1 2.6 0l.5.5a1.8 1.8 0 0 1 0 2.6L8 19.1 4 20ZM14.5 6.5l3 3',
        'hapus' => 'M4.5 7h15M9.5 7V4.5h5V7m3 0-.8 12a1.5 1.5 0 0 1-1.5 1.4H8.8A1.5 1.5 0 0 1 7.3 19L6.5 7M10 11v5.5m4-5.5v5.5',
    ][$icon] : null;
    if ($icon) {
        $class = "action-icon action-icon--{$icon}";
        $attributes = $attributes->merge(['title' => trim(strip_tags($slot))]);
        $slot = new \Illuminate\Support\HtmlString('<svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$gambar.'"/></svg><span class="sr-only">'.$slot.'</span>');
    }
@endphp

@if ($href !== null || $attributes->has(':href') || $attributes->has('x-bind:href'))
    <a @if ($href !== null) href="{{ $href }}" @endif {{ $attributes->class($class) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class($class)->merge(['type' => 'button']) }}>{{ $slot }}</button>
@endif
