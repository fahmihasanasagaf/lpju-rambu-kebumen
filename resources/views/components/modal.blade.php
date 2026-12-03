{{--
    Dialog di tengah layar. Tampil saat ekspresi `show` bernilai benar; `close` dipanggil saat Esc atau klik di luar.

    <x-modal show="editing" close="cancelEdit()" title="Ubah sumber dana">... <x-slot:footer>...</x-slot:footer></x-modal>

    - heading: ekspresi Alpine untuk judul yang berubah-ubah (menggantikan `title`).
--}}
@props([
    'show',
    'close',
    'title' => '',
    'heading' => null,
    'description' => null,
    'id' => 'modal-'.\Illuminate\Support\Str::random(6),
])

<div x-cloak x-show="{{ $show }}" x-transition.opacity class="fixed inset-0 z-[120] flex items-center justify-center bg-navy-950/60 p-4" @keydown.escape.window="{{ $show }} && {{ $close }}">
    <div @click.outside="{{ $close }}" @keydown.escape="{{ $close }}" {{ $attributes->merge(['class' => 'w-full max-w-md rounded-2xl bg-white p-6 shadow-xl']) }} role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <h3 id="{{ $id }}-title" class="text-lg font-semibold text-navy-900" @if ($heading) x-text="{{ $heading }}" @endif>{{ $title }}</h3>
        @if ($description)
            <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
        @endif
        <div class="mt-4">{{ $slot }}</div>
        @isset($footer)
            <div class="mt-6 flex flex-wrap justify-end gap-2">{{ $footer }}</div>
        @endisset
    </div>
</div>
