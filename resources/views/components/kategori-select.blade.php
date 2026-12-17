{{--
    Pilihan kategori aset dua langkah: kategori utama, lalu sub-kategori bila ada (misalnya Panel surya → 3 in 1).
    Nilai yang tersimpan di model adalah nama lengkapnya ("Biasa" atau "Panel surya 3 in 1").

    <x-kategori-select jenis="lpju" label="LPJU" model="form.jenis_lpju" error="fieldErrors.jenis_lpju" />
    id-prefix: awalan id elemen bila komponen untuk jenis yang sama dipakai lebih dari sekali di satu halaman.

    Tidak tampil apa pun bila jenis aset ini belum punya kategori di Master data.
--}}
@props(['jenis', 'label', 'model', 'error' => null, 'idPrefix' => 'kategori'])

@php($struktur = \App\Models\KategoriAset::strukturUntuk($jenis))

@once
    <script>
        function kategoriSelect(struktur) {
            return {
                value: '', induk: '', anak: '', lama: '',
                init() {
                    this.baca(this.value);
                    // Form edit mengisi nilai setelah data dimuat: pilihan ikut menyesuaikan.
                    this.$watch('value', (value) => { if (value !== this.lengkap) this.baca(value); });
                },
                get node() { return struktur.find((item) => item.nama === this.induk) || null; },
                get pilihanAnak() { return this.node?.anak || []; },
                get lengkap() {
                    if (this.induk === '__lama__') return this.lama;
                    if (!this.node) return '';
                    if (!this.pilihanAnak.length) return this.node.nama;
                    return this.anak ? `${this.node.nama} ${this.anak}` : '';
                },
                baca(value) {
                    this.lama = '';
                    this.anak = '';
                    if (!value) { this.induk = ''; return; }
                    for (const item of struktur) {
                        if (!item.anak.length && item.nama === value) { this.induk = item.nama; return; }
                        const anak = item.anak.find((nama) => `${item.nama} ${nama}` === value);
                        if (anak) { this.induk = item.nama; this.anak = anak; return; }
                    }
                    // Nilai lama yang tidak ada di daftar tetap ditampilkan dan tersimpan apa adanya.
                    this.lama = value;
                    this.induk = '__lama__';
                },
                pilihInduk() {
                    this.anak = '';
                    this.value = this.lengkap;
                },
                pilihAnak() { this.value = this.lengkap; },
            };
        }
    </script>
@endonce

@if ($struktur)
    <div x-data="kategoriSelect(@js($struktur))" x-modelable="value" x-model="{{ $model }}" {{ $attributes->class(['grid grid-cols-1 gap-4 sm:grid-cols-2']) }}>
        <div :class="pilihanAnak.length || 'sm:col-span-2'">
            <label for="{{ $idPrefix }}-{{ $jenis }}" class="field-label">Jenis {{ $label }} <span class="text-red-500">*</span></label>
            <select id="{{ $idPrefix }}-{{ $jenis }}" x-model="induk" @change="pilihInduk()" class="field-input" required>
                <option value="">Pilih jenis {{ $label }}</option>
                @foreach ($struktur as $kategori)
                    <option value="{{ $kategori['nama'] }}">{{ $kategori['nama'] }}</option>
                @endforeach
                {{-- Safari tetap menampilkan <option> yang disembunyikan, jadi pilihan nilai lama hanya dibuat bila ada. --}}
                <template x-if="lama">
                    <option value="__lama__" :selected="induk === '__lama__'" x-text="`${lama} (nilai lama, tidak ada di daftar)`"></option>
                </template>
            </select>
            @if ($error)
                <p x-show="{{ $error }}" class="field-error" x-text="{{ $error }}"></p>
            @endif
        </div>
        <div x-show="pilihanAnak.length" x-cloak>
            <label for="{{ $idPrefix }}-{{ $jenis }}-tipe" class="field-label">Tipe <span x-text="induk.toLowerCase()"></span> <span class="text-red-500">*</span></label>
            <select id="{{ $idPrefix }}-{{ $jenis }}-tipe" x-model="anak" @change="pilihAnak()" class="field-input">
                <option value="">Pilih tipe</option>
                <template x-for="nama in pilihanAnak" :key="nama">
                    <option :value="nama" x-text="nama" :selected="nama === anak"></option>
                </template>
            </select>
        </div>
    </div>
@endif
