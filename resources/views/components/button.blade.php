{{--
    Tombol panel internal. Dengan href menjadi tautan (<a>), tanpa href menjadi <button type="button">.
    Atribut Alpine diteruskan; binding berawalan titik dua ditulis dengan dua titik dua (::href, ::disabled).

    <x-button variant="primary" type="submit">Simpan</x-button>
    <x-button href="{{ route('assets.index') }}">Kembali</x-button>
    <x-button variant="link-danger" @click="hapus(item)">Hapus</x-button>

    variant: default | primary | link | link-danger
--}}
@props([
    'variant' => 'default',
    'href' => null,
])

@php
    $class = [
        'default' => 'action-button',
        'primary' => 'action-button-primary disabled:opacity-60',
        'link' => 'action-link',
        'link-danger' => 'action-link text-red-600',
    ][$variant];
@endphp

@if ($href !== null || $attributes->has(':href') || $attributes->has('x-bind:href'))
    <a @if ($href !== null) href="{{ $href }}" @endif {{ $attributes->class($class) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class($class)->merge(['type' => 'button']) }}>{{ $slot }}</button>
@endif
