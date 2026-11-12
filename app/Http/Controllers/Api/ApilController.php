<?php

namespace App\Http\Controllers\Api;

use App\Models\Apil;

/**
 * Data APIL (lampu lalu lintas simpang tiga warna). Kolom dan alurnya sama dengan LPJU,
 * jadi seluruh logika diwarisi dari LpjuController; hanya model dan kunci jenisnya yang berbeda.
 */
class ApilController extends LpjuController
{
    protected string $model = Apil::class;

    protected string $jenis = 'apil';
}
