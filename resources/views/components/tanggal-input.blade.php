{{--
    Kolom tanggal: klik di mana saja membuka kalender, tombol "Hari ini", dan tanggalnya dibaca ulang dengan nama hari.
    <x-tanggal-input id="tanggal_pasang" label="Tanggal pasang" model="form.tanggal_pasang" error="fieldErrors.tanggal_pasang" />
--}}
@props(['id', 'label', 'model', 'error'])

<div {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-2">
        <label for="{{ $id }}" class="field-label">{{ $label }}</label>
        {{-- Format sv-SE menghasilkan YYYY-MM-DD menurut jam perangkat. --}}
        <button type="button" @click="{{ $model }} = new Date().toLocaleDateString('sv-SE')" class="text-xs font-semibold text-teal-700 hover:underline" aria-label="Isi {{ strtolower($label) }} dengan hari ini">Hari ini</button>
    </div>
    <input id="{{ $id }}" x-model="{{ $model }}" type="date" @click="$el.showPicker?.()" class="field-input cursor-pointer tabular-nums">
    <p x-show="{{ $model }}" class="mt-1 text-xs text-slate-600" x-text="{{ $model }} ? new Date(`${String({{ $model }}).slice(0, 10)}T00:00`).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : ''"></p>
    <p x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
</div>
