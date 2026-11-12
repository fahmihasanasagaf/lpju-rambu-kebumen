<?php

namespace App\Models;

/**
 * APIL (lampu lalu lintas simpang tiga warna). Kolom dan relasinya sama dengan LPJU,
 * jadi model ini hanya mengganti tabelnya. Relasi aduan/histori tetap tercatat sebagai
 * App\Models\Apil karena morph class diambil dari kelas yang dipakai (static::class).
 */
class Apil extends Lpju
{
    protected $table = 'apil';
}
