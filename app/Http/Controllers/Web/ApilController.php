<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\ApilRequest;
use App\Models\Apil;

/**
 * Halaman inventaris APIL: memakai view dan alur LPJU, ditambah kolom jenis APIL.
 */
class ApilController extends LpjuController
{
    protected array $jenis = ['key' => 'apil', 'label' => 'APIL', 'nama' => 'alat pemberi isyarat lalu lintas'];

    protected string $model = Apil::class;

    protected string $request = ApilRequest::class;
}
