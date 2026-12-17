{{--
    Kolom "Ruas jalan" di bawah alamat. Diketik petugas (tidak diisi dari peta), karena nama ruas resmi hanya diketahui dinas.

    <x-ruas-jalan-field />                                                               form aset (form.ruas_jalan)
    <x-ruas-jalan-field id="titik-ruas-jalan" model="selected.data.ruas_jalan" dekat="selected.dekat" contoh="`Ikut data awal: ${form.ruas_jalan}`" />
    lebar: kelas lebar kolom; bawaannya selebar dua kolom.
    contoh: ekspresi Alpine untuk teks petunjuk di dalam kolom.
    dekat: daftar aset lain dalam 10 m dari titik (peringatan titik ganda).
--}}
@props(['id' => 'ruas_jalan', 'model' => 'form.ruas_jalan', 'dekat' => 'asetDekat', 'contoh' => "'Nama ruas resmi dari dinas'", 'lebar' => 'sm:col-span-2'])

<div {{ $attributes->merge(['class' => $lebar]) }}>
    <label for="{{ $id }}" class="field-label">Ruas jalan</label>
    <input id="{{ $id }}" x-model="{{ $model }}" type="text" maxlength="255" class="field-input" :placeholder="{{ $contoh }}">
    <div x-show="({{ $dekat }} || []).length" x-cloak role="status" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
        <p class="font-semibold">Mungkin sudah terdata: ada aset lain dalam 10 m dari titik ini.</p>
        <ul class="mt-1 space-y-0.5">
            <template x-for="aset in ({{ $dekat }} || [])" :key="aset.kode">
                <li><a :href="aset.url" target="_blank" class="font-semibold underline" x-text="aset.kode"></a> <span x-text="`${aset.jenis_label}, ${aset.alamat} (${aset.jarak} m)`"></span></li>
            </template>
        </ul>
    </div>
</div>
