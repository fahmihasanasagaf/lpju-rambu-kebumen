<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\RambuRequest;
use App\Models\Rambu;

/**
 * Halaman inventaris rambu: alur sama dengan LPJU, dengan view sendiri karena ada kolom jenis rambu.
 */
class RambuController extends LpjuController
{
    protected array $jenis = ['key' => 'rambu', 'label' => 'Rambu', 'nama' => 'rambu lalu lintas'];

    protected string $model = Rambu::class;

    protected string $request = RambuRequest::class;

    protected string $views = 'assets.rambu';
}
