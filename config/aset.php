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

    /* Nama tampilan setiap jenis aset. */
    'label' => [
        'lpju' => 'LPJU',
        'rambu' => 'Rambu',
        'apil' => 'APIL',
    ],

    /* Kewenangan (pengelola) aset, dipakai semua jenis aset termasuk jenis tambahan. Kunci tersimpan di kolom kewenangan. */
    'kewenangan' => [
        'kementerian' => 'Kementerian',
        'provinsi' => 'Provinsi',
        'kabupaten' => 'Kabupaten',
        'desa' => 'Desa',
    ],
];
