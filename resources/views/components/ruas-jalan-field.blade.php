{{--
    Kolom "Ruas jalan" di bawah alamat. Terisi langsung dari peta setiap titik dipilih atau digeser; tetap bisa diketik.

    <x-ruas-jalan-field />                                                               form aset (form.ruas_jalan, mencariJalan)
    <x-ruas-jalan-field id="titik-ruas-jalan" model="selected.data.ruas_jalan" loading="selected.mencari" />
--}}
@props(['id' => 'ruas_jalan', 'model' => 'form.ruas_jalan', 'loading' => 'mencariJalan'])

<div {{ $attributes->merge(['class' => 'sm:col-span-2']) }}>
    <label for="{{ $id }}" class="field-label">Ruas jalan</label>
    <input id="{{ $id }}" x-model="{{ $model }}" type="text" maxlength="255" class="field-input" placeholder="Terisi otomatis dari titik di peta">
    <p x-show="{{ $loading }}" x-cloak class="mt-1 text-xs text-slate-500">Mencari nama jalan dari peta...</p>
</div>
