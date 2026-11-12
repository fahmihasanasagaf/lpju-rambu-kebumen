<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DesaRequest;
use App\Models\Desa;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * API master data desa/kelurahan (login token). Baca: admin dan operator. Tambah/ubah/hapus: admin.
 * Aturan bisnisnya ada di MasterDataService, dipakai bersama Web\DesaController.
 */
class DesaController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function index(): JsonResponse
    {
        return response()->json(Desa::with('kecamatan')->get());
    }

    public function store(DesaRequest $request): JsonResponse
    {
        return response()->json($this->masterData->createDesa($request->validated()), 201);
    }

    public function show(Desa $desa): JsonResponse
    {
        return response()->json($desa->load('kecamatan'));
    }

    public function update(DesaRequest $request, Desa $desa): JsonResponse
    {
        return response()->json($this->masterData->updateDesa($desa, $request->validated()));
    }

    public function destroy(Desa $desa): JsonResponse
    {
        $this->masterData->deleteDesa($desa);

        return response()->json(['message' => 'Desa berhasil dihapus']);
    }
}
