<?php

namespace App\Http\Controllers\Web;

use App\Models\Apil;

/**
 * Halaman inventaris APIL: memakai view dan alur LPJU karena kolomnya sama.
 */
class ApilController extends LpjuController
{
    protected array $jenis = ['key' => 'apil', 'label' => 'APIL', 'nama' => 'lampu lalu lintas simpang tiga warna'];

    protected string $model = Apil::class;
}
