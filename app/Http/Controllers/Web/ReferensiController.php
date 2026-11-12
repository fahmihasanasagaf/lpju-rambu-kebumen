<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\SumberDana;
use Illuminate\Http\JsonResponse;

/**
 * Daftar pilihan untuk form di panel (admin dan operator): desa beserta kecamatannya, dan sumber dana.
 */
class ReferensiController extends Controller
{
    public function desa(): JsonResponse
    {
        return response()->json(Desa::with('kecamatan')->orderBy('desa')->get());
    }

    public function sumberDana(): JsonResponse
    {
        return response()->json(SumberDana::orderBy('nama_sumber')->get());
    }
}
