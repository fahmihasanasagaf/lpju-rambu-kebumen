<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KecamatanRequest;
use App\Models\Kecamatan;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * API master data kecamatan (login token). Baca: admin dan operator. Tambah/ubah/hapus: admin.
 * Aturan bisnisnya ada di MasterDataService, dipakai bersama Web\KecamatanController.
 */
class KecamatanController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function index(): JsonResponse
    {
        return response()->json(Kecamatan::all());
    }

    public function store(KecamatanRequest $request): JsonResponse
    {
        return response()->json($this->masterData->createKecamatan($request->validated()), 201);
    }

    public function show(Kecamatan $kecamatan): JsonResponse
    {
        return response()->json($kecamatan->load('desa'));
    }

    public function update(KecamatanRequest $request, Kecamatan $kecamatan): JsonResponse
    {
        return response()->json($this->masterData->updateKecamatan($kecamatan, $request->validated()));
    }

    public function destroy(Kecamatan $kecamatan): JsonResponse
    {
        $this->masterData->deleteKecamatan($kecamatan);

        return response()->json(['message' => 'Kecamatan berhasil dihapus']);
    }
}
