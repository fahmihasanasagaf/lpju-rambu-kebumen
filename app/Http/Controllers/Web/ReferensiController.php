<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Daftar pilihan untuk form di panel (admin dan operator): kecamatan, desa beserta kecamatannya, dan sumber dana.
 */
class ReferensiController extends Controller
{
    /**
     * Operator yang bisa dipilih sebagai penanggung jawab perbaikan (hanya id dan nama).
     */
    public function petugas(): JsonResponse
    {
        return response()->json(User::where('role', 'operator')->orderBy('name')->get(['id', 'name']));
    }

    public function kecamatan(): JsonResponse
    {
        return response()->json(Kecamatan::orderBy('kecamatan')->get());
    }

    public function desa(): JsonResponse
    {
        return response()->json(Desa::with('kecamatan')->orderBy('desa')->get());
    }

    public function sumberDana(): JsonResponse
    {
        return response()->json(SumberDana::orderBy('nama_sumber')->get());
    }
}
