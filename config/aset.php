<?php

use App\Models\Apil;
use App\Models\Lpju;
use App\Models\Rambu;

return [
    /*
    | Jenis aset yang dikelola. Kunci dipakai di URL, API, dan kode QR; nilainya model Eloquent,
    | yang juga tersimpan di kolom aset_type pada tabel aduan dan histori.
    */
    'jenis' => [
        'lpju' => Lpju::class,
        'rambu' => Rambu::class,
        'apil' => Apil::class,
    ],

    /*
    | Jenis APIL menurut jumlah warna lampunya (PM Perhubungan No. 49 Tahun 2014).
    | Lampu satu warna adalah warning light: hanya kuning berkedip.
    */
    'jenis_apil' => [
        'Lampu tiga warna',
        'Lampu dua warna',
        'Lampu satu warna (warning light)',
    ],
];
