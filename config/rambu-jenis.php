<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kategori Jenis Rambu
    |--------------------------------------------------------------------------
    |
    | Satu-satunya daftar kategori jenis rambu. Menambah kategori cukup
    | menambah satu entri di sini; form dan validasi API membaca daftar ini
    | sehingga keduanya tidak perlu diubah terpisah.
    |
    | Nilai pada kolom rambu.jenis_rambu tidak dimigrasikan. Data lama yang
    | tidak terdaftar di sini tetap disimpan dan tetap dapat diedit.
    |
    */
    'kategori' => [
        'Rambu peringatan',
        'Rambu larangan',
        'Rambu perintah',
        'Rambu petunjuk',
        'Papan tambahan',
    ],

];
