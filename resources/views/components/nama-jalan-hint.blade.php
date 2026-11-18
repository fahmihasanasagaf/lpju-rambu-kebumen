{{--
    Keterangan di bawah kolom alamat: nama jalan yang terbaca dari peta, dengan tombol "Pakai" bila berbeda dari isian.

    <x-nama-jalan-hint />                                       untuk form aset (form.alamat, jalanTerdeteksi)
    <x-nama-jalan-hint model="selected.data.alamat" current="selected.data.alamat || form.alamat" jalan="selected.jalan" loading="selected.mencari" />
--}}
@props(['model' => 'form.alamat', 'current' => null, 'jalan' => 'jalanTerdeteksi', 'loading' => 'mencariJalan'])

<p x-show="{{ $loading }}" x-cloak class="mt-1 text-xs text-slate-500">Mencari nama jalan dari peta...</p>
<p x-show="!({{ $loading }}) && {{ $jalan }} && {{ $jalan }} !== ({{ $current ?? $model }})" x-cloak class="mt-1 text-xs text-slate-600">
    Nama jalan dari peta: <strong class="text-navy-900" x-text="{{ $jalan }}"></strong>
    <button type="button" @click="{{ $model }} = {{ $jalan }}" class="ml-1 font-semibold text-teal-700 hover:underline">Pakai</button>
</p>
