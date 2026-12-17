{{--
    Baris simpan di bawah form aset, selalu terlihat di layar komputer. Kesalahan isian ikut tampil di sini
    karena kolomnya bisa berada di luar layar. Induk Alpine menyediakan saving, error, dan fieldErrors.

    <x-form-simpan :batal="route('assets.index')" teks="editing ? 'Simpan perubahan' : 'Simpan LPJU'" />
    teks: ekspresi Alpine.
--}}
@props(['batal', 'teks'])

{{-- Pesan kesalahan hilang begitu isian diperbaiki, termasuk desa yang terisi dari peta. --}}
<div x-init="$watch('form', () => { error = ''; locationError = ''; fieldErrors = {}; })" class="flex flex-wrap items-center justify-end gap-3 rounded-2xl border border-border bg-white px-5 py-4 shadow-sm lg:sticky lg:bottom-4 lg:z-40 lg:shadow-lg">
    <p class="mr-auto w-full text-sm sm:w-auto" :class="(error || Object.keys(fieldErrors).length) ? 'font-medium text-red-600' : 'text-slate-600'" x-text="Object.values(fieldErrors)[0] || error || 'Kolom bertanda * wajib diisi.'"></p>
    <x-button href="{{ $batal }}">Batal</x-button>
    <x-button variant="primary" type="submit" ::disabled="saving" class="gap-2 disabled:cursor-not-allowed">
        <span x-show="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
        <span x-text="saving ? 'Menyimpan...' : ({{ $teks }})">Simpan</span>
    </x-button>
</div>
