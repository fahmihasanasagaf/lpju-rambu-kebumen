{{--
    Kartu foto di form aset dengan pratinjau. Induk Alpine menyediakan form.foto, currentPhoto, dan fieldErrors.foto.
    <x-foto-aset />
--}}
<x-form-section icon="foto" judul="Foto aset" keterangan="JPG, PNG, atau WEBP, maksimal 2 MB. Boleh menyusul.">
    <div x-data="{ pratinjau: '' }" class="flex flex-wrap items-center gap-4">
        <img x-show="pratinjau || currentPhoto" :src="pratinjau || (currentPhoto && (currentPhoto.startsWith('http') ? currentPhoto : `/storage/${currentPhoto}`))" alt="Foto aset" class="h-32 w-44 rounded-xl border border-border object-cover">
        <div>
            <label class="action-button cursor-pointer has-focus-visible:ring-2 has-focus-visible:ring-teal-500">
                <span x-text="pratinjau || currentPhoto ? 'Ganti foto' : 'Ambil / pilih foto'">Ambil / pilih foto</span>
                <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="form.foto = $event.target.files[0] || null; URL.revokeObjectURL(pratinjau); pratinjau = form.foto ? URL.createObjectURL(form.foto) : ''">
            </label>
            <p x-show="form.foto" class="mt-2 break-all text-xs text-slate-600" x-text="form.foto?.name"></p>
            <p x-show="fieldErrors.foto" class="field-error" x-text="fieldErrors.foto"></p>
        </div>
    </div>
</x-form-section>
