<?php

namespace App\Models;

/**
 * APIL (alat pemberi isyarat lalu lintas). Kolom dan relasinya sama dengan LPJU ditambah
 * jenis_apil, jadi model ini hanya mengganti tabel dan menambah kolom itu. Relasi aduan/histori tetap tercatat sebagai
 * App\Models\Apil karena morph class diambil dari kelas yang dipakai (static::class).
 */
class Apil extends Lpju
{
    protected $table = 'apil';

    public function __construct(array $attributes = [])
    {
        $this->mergeFillable(['jenis_apil']);

        parent::__construct($attributes);
    }
}
