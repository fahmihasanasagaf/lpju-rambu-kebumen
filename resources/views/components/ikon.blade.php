{{--
    Gambar ikon garis untuk panel; warna mengikuti teks, ukuran bawaan 1,5rem.
    <x-ikon nama="aduan" />   nama: lihat daftar di bawah.
--}}
@props(['nama'])

@php($gambar = [
    'aduan' => 'M12 8v4m0 3.5v.01M5 4h14a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-6l-4 3v-3H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z',
    'cari' => 'm20 20-4.5-4.5M17.5 11a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z',
    'tambah' => 'M12 5v14M5 12h14',
    'ruas' => 'M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21Zm0-14.5v6m-3-3h6',
    'titik' => 'M12 2.5v3m0 13v3M2.5 12h3m13 0h3M18.5 12a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Zm-4.5 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
    'laporan' => 'M4 19V5m0 14h16M8 15V9m4 6V5m4 10v-4m4 4V7',
    'petugas' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-8a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-3v6m3-3h-6',
    'stiker' => 'M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h2v2h-2v-2Zm4 0h2m-6 6h2m2-2h2v2h-2v-2Z',
    'unduh' => 'M12 4v11m0 0 4.5-4.5M12 15l-4.5-4.5M4.5 19.5h15',
    'unggah' => 'M12 15V4m0 0 4.5 4.5M12 4 7.5 8.5M4.5 19.5h15',
    'lokasi' => 'M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
    'data' => 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01',
    'anggaran' => 'M5 6.5h14a1 1 0 0 1 1 1V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7.5a1 1 0 0 1 1-1ZM4 11h16M8 4v4m8-4v4',
    'foto' => 'M4.5 8h3L9 5.5h6L16.5 8h3a1 1 0 0 1 1 1v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Zm7.5 8.5a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z',
    'histori' => 'M12 7.5V12l3 2m5.5-2a8.5 8.5 0 1 1-17 0 8.5 8.5 0 0 1 17 0Z',
    'rusak' => 'M12 9v4m0 3.5v.01M10.3 4.5 2.9 17.3A2 2 0 0 0 4.6 20.3h14.8a2 2 0 0 0 1.7-3L13.7 4.5a2 2 0 0 0-3.4 0Z',
    'selesai' => 'm8.5 12.5 2.5 2.5 5-5.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
][$nama])

<svg {{ $attributes->merge(['class' => 'h-6 w-6']) }} aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $gambar }}" /></svg>
