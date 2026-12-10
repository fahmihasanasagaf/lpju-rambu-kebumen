{{--
    Pilihan kewenangan aset dari config/aset.php, untuk form aset dan filter daftar aset.
    <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" />
    kosong: teks pilihan tanpa nilai, misalnya "Semua kewenangan" untuk filter.
    belum-diisi: tambah pilihan "Belum diisi" (nilai kosong) untuk filter.
--}}
@props(['id', 'model', 'kosong' => 'Belum diisi', 'error' => null, 'belumDiisi' => false])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="field-label">Kewenangan</label>
    <select id="{{ $id }}" x-model="{{ $model }}" class="field-input">
        <option value="">{{ $kosong }}</option>
        @if ($belumDiisi)
            <option value="kosong">Belum diisi</option>
        @endif
        @foreach (config('aset.kewenangan') as $key => $label)
            <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
    </select>
    @if ($error)
        <p x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
    @endif
</div>
