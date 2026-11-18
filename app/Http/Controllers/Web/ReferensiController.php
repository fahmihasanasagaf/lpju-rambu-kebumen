<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\NamaJalanRequest;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\NamaJalanService;
use Illuminate\Http\JsonResponse;

/**
 * Daftar pilihan untuk form di panel (admin dan operator): kecamatan, desa beserta kecamatannya, sumber dana,
 * dan nama jalan dari koordinat yang dipilih di peta.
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

    /**
     * Nama jalan dan desa di koordinat yang dipilih di peta (OpenStreetMap), untuk mengisi alamat otomatis.
     */
    public function namaJalan(NamaJalanRequest $request, NamaJalanService $namaJalan): JsonResponse
    {
        return response()->json($namaJalan->cari((float) $request->validated('lat'), (float) $request->validated('lng')));
    }
}
