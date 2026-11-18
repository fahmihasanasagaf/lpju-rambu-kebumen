<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ApilRequest;
use App\Models\Apil;

/**
 * API APIL (alat pemberi isyarat lalu lintas). Alurnya sama dengan LPJU, jadi logikanya
 * diwarisi dari LpjuController; yang berbeda model, label, dan validasi jenis APIL.
 */
class ApilController extends LpjuController
{
    protected string $model = Apil::class;

    protected string $request = ApilRequest::class;

    protected string $label = 'APIL';
}
