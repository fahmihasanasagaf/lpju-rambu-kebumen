{{--
    Kartu pemasangan dan anggaran di form aset. Induk Alpine menyediakan form, fieldErrors, dan sumberOptions.
    <x-pemasangan-aset />
--}}
<x-form-section judul="Pemasangan dan anggaran" keterangan="Boleh dikosongkan dan dilengkapi nanti.">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-6">
        <x-kewenangan-select id="kewenangan" model="form.kewenangan" error="fieldErrors.kewenangan" class="lg:col-span-2" />
        <x-searchable-select id="sumber_dana_search" label="Sumber dana" model="form.sumber_dana_id" options="sumberOptions" placeholder="Pilih sumber dana" error="fieldErrors.sumber_dana_id" empty-text="Sumber dana tidak ditemukan" class="lg:col-span-2" />
        <div class="sm:col-span-2">
            <label for="tahun_anggaran" class="field-label">Tahun anggaran</label>
            <input id="tahun_anggaran" name="tahun_anggaran" type="number" inputmode="numeric" min="1900" max="2100" x-model.number="form.tahun_anggaran" class="field-input" placeholder="Contoh: 2026">
            <p x-show="fieldErrors.tahun_anggaran" class="field-error" x-text="fieldErrors.tahun_anggaran"></p>
        </div>
        <x-tanggal-input id="tanggal_diterima" label="Tanggal diterima" model="form.tanggal_diterima" error="fieldErrors.tanggal_diterima" class="lg:col-span-3" />
        <x-tanggal-input id="tanggal_pasang" label="Tanggal pasang" model="form.tanggal_pasang" error="fieldErrors.tanggal_pasang" class="lg:col-span-3" />
    </div>
</x-form-section>
