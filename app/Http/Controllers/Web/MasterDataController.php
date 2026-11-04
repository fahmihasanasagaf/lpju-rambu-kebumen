<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman master data khusus admin: data acuan kecamatan, desa, dan sumber dana yang dipakai form aset.
 * Data dan proses simpan ditangani Api\KecamatanController, Api\DesaController, dan Api\SumberDanaController.
 */
class MasterDataController extends Controller
{
    public function __invoke(): View
    {
        return view('master-data.index');
    }
}
