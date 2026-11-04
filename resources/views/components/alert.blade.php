{{--
    Pesan status yang tampil bila ekspresi Alpine `message` berisi teks.

    <x-alert type="error" message="error" />   type: error | success | warning
--}}
@props([
    'type' => 'error',
    'message',
])

@php
    $styles = [
        'error' => 'border-red-200 bg-red-50 text-red-700',
        'success' => 'border-teal-200 bg-teal-50 text-teal-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    ];
@endphp

<div x-cloak x-show="{{ $message }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'rounded-xl border px-4 py-3 text-sm '.($styles[$type] ?? $styles['error'])]) }}>
    <span x-text="{{ $message }}"></span>{{ $slot }}
</div>
