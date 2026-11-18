{{--
    Pilihan jenis aset di kanan judul halaman Data Aset; memilih jenis lain membuka daftarnya.

    <x-asset-type-select current="lpju" />
--}}
@props(['current'])

@once
    <script>
        // Pesan hasil "Tambah per ruas jalan" (berisi jumlah dan rentang kode per jenis aset) dibawa lewat sessionStorage, sekali tampil.
        window.takeBatchNotice = () => {
            try {
                const message = sessionStorage.getItem('asset-batch-notice');
                sessionStorage.removeItem('asset-batch-notice');
                return message || 'Aset berhasil ditambahkan.';
            } catch (e) {
                return 'Aset berhasil ditambahkan.';
            }
        };
    </script>
@endonce

<div x-data="{ jenisAset: @js($current), pilihanJenis: [{ value: 'lpju', label: 'LPJU' }, { value: 'rambu', label: 'Rambu' }, { value: 'apil', label: 'APIL' }] }"
     x-init="$watch('jenisAset', (jenis) => { if (jenis && jenis !== @js($current)) window.location.href = `/assets/${jenis}`; })"
     class="relative z-30 w-full sm:w-52">
    <x-searchable-select id="jenis-aset" label="Jenis aset" model="jenisAset" options="pilihanJenis" placeholder="Pilih jenis aset..." :clearable="false" />
</div>
