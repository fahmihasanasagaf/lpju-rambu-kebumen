{{--
    Kartu foto di form aset: kotak besar untuk mengetuk atau menyeret foto, lalu pratinjaunya.
    Foto diperkecil dulu di browser. Induk Alpine menyediakan form.foto, currentPhoto, dan fieldErrors.foto.
    <x-foto-aset />
--}}
<x-form-section judul="Foto aset" keterangan="Boleh menyusul. Foto besar dari HP diperkecil otomatis.">
    <div x-data="{
        pratinjau: '', sibuk: false, seret: false, salah: '',
        get gambar() { return this.pratinjau || (this.currentPhoto && (this.currentPhoto.startsWith('http') ? this.currentPhoto : `/storage/${this.currentPhoto}`)) || ''; },
        async pakai(file) {
            if (!file) return;
            this.salah = '';
            this.sibuk = true;
            const kecil = await window.kecilkanFoto(file);
            this.sibuk = false;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(kecil.type) || kecil.size > 2 * 1024 * 1024) {
                this.salah = 'Foto ini tidak bisa dipakai. Pilih JPG, PNG, atau WEBP, maksimal 2 MB.';
                return;
            }
            this.batal();
            this.form.foto = kecil;
            this.pratinjau = URL.createObjectURL(kecil);
        },
        batal() {
            URL.revokeObjectURL(this.pratinjau);
            this.pratinjau = '';
            this.form.foto = null;
        },
    }">
        <label @dragover.prevent="seret = true" @dragleave="seret = false" @drop.prevent="seret = false; pakai($event.dataTransfer.files[0])"
            :class="{ 'border-teal-600 bg-teal-50': seret, 'border-slate-300 bg-slate-50 hover:border-slate-400': !seret, 'pointer-events-none opacity-60': sibuk }"
            class="flex min-h-56 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border-2 border-dashed p-4 text-center transition-colors has-focus-visible:ring-2 has-focus-visible:ring-teal-500">
            <img x-show="gambar" :src="gambar || null" alt="Foto aset" class="max-h-80 rounded-lg object-contain">
            <x-ikon nama="foto" x-show="!gambar" class="h-10 w-10 text-slate-400" />
            <span class="text-sm font-semibold text-navy-900" x-text="sibuk ? 'Memproses foto...' : (gambar ? 'Ketuk untuk mengganti foto' : 'Ambil atau pilih foto')">Ambil atau pilih foto</span>
            <span x-show="!gambar" class="text-xs text-slate-600">atau seret foto ke kotak ini (JPG, PNG, WEBP)</span>
            <input id="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pakai($event.target.files[0]); $event.target.value = ''">
        </label>
        <button type="button" x-show="pratinjau" @click="batal()" class="mt-3 text-sm font-semibold text-red-600 hover:underline" x-text="currentPhoto ? 'Batal ganti, pakai foto lama' : 'Hapus foto'"></button>
        <p x-show="salah || fieldErrors.foto" class="field-error" x-text="salah || fieldErrors.foto"></p>
    </div>
</x-form-section>
