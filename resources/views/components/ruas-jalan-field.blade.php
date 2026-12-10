{{--
    Kolom "Ruas jalan" di bawah alamat. Terisi langsung dari peta setiap titik dipilih atau digeser; tetap bisa diketik.

    <x-ruas-jalan-field />                                                               form aset (form.ruas_jalan, mencariJalan)
    <x-ruas-jalan-field id="titik-ruas-jalan" model="selected.jalan" loading="selected.mencari" dekat="selected.dekat" />
    dekat: daftar aset lain dalam 10 m dari titik (peringatan titik ganda).
--}}
@props(['id' => 'ruas_jalan', 'model' => 'form.ruas_jalan', 'loading' => 'mencariJalan', 'dekat' => 'asetDekat'])

<div {{ $attributes->merge(['class' => 'sm:col-span-2']) }}>
    <label for="{{ $id }}" class="field-label">Ruas jalan</label>
    <input id="{{ $id }}" x-model="{{ $model }}" type="text" maxlength="255" class="field-input" placeholder="Terisi otomatis dari titik di peta">
    <p x-show="{{ $loading }}" x-cloak class="mt-1 text-xs text-slate-500">Mencari nama jalan dari peta...</p>
    <div x-show="({{ $dekat }} || []).length" x-cloak role="status" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
        <p class="font-semibold">Mungkin sudah terdata: ada aset lain dalam 10 m dari titik ini.</p>
        <ul class="mt-1 space-y-0.5">
            <template x-for="aset in ({{ $dekat }} || [])" :key="aset.kode">
                <li><a :href="aset.url" target="_blank" class="font-semibold underline" x-text="aset.kode"></a> <span x-text="`${aset.jenis_label}, ${aset.alamat} (${aset.jarak} m)`"></span></li>
            </template>
        </ul>
    </div>
</div>
