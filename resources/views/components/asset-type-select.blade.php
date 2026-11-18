{{--
    Pilihan jenis aset di kanan judul halaman Data Aset; memilih jenis lain membuka daftarnya.

    <x-asset-type-select current="lpju" />
--}}
@props(['current'])

<div x-data="{ jenisAset: @js($current), pilihanJenis: [{ value: 'lpju', label: 'LPJU' }, { value: 'rambu', label: 'Rambu' }, { value: 'apil', label: 'APIL' }] }"
     x-init="$watch('jenisAset', (jenis) => { if (jenis && jenis !== @js($current)) window.location.href = `/assets/${jenis}`; })"
     class="relative z-30 w-full sm:w-52">
    <x-searchable-select id="jenis-aset" label="Jenis aset" model="jenisAset" options="pilihanJenis" placeholder="Pilih jenis aset..." :clearable="false" />
</div>
