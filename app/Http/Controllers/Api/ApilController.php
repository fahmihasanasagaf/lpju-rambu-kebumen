<?php

namespace App\Http\Controllers\Api;

use App\Models\Apil;

/**
 * API APIL (lampu lalu lintas simpang tiga warna). Kolom dan alurnya sama dengan LPJU,
 * jadi seluruh logika diwarisi dari LpjuController; hanya model dan labelnya yang berbeda.
 */
class ApilController extends LpjuController
{
    protected string $model = Apil::class;

    protected string $label = 'APIL';
}
