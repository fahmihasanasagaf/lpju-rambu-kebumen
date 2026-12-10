{{--
    Pilihan kewenangan aset dari config/aset.php, untuk form aset dan filter daftar aset.
    <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" />
    kosong: teks pilihan tanpa nilai, misalnya "Semua kewenangan" untuk filter.
--}}
@props(['id', 'model', 'kosong' => 'Belum diisi', 'error' => null])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="field-label">Kewenangan</label>
    <select id="{{ $id }}" x-model="{{ $model }}" class="field-input">
        <option value="">{{ $kosong }}</option>
        @foreach (config('aset.kewenangan') as $key => $label)
            <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
    </select>
    @if ($error)
        <p x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
    @endif
</div>
