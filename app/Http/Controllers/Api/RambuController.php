<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\RambuRequest;
use App\Models\Rambu;

/**
 * API rambu: alur sama dengan LPJU, ditambah kolom dan filter jenis rambu (RambuRequest, AssetService).
 */
class RambuController extends LpjuController
{
    protected string $model = Rambu::class;

    protected string $request = RambuRequest::class;

    protected string $label = 'Rambu';
}
