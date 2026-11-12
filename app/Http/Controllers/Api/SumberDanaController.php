<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SumberDanaRequest;
use App\Models\SumberDana;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * API master data sumber dana (asal anggaran aset). Baca: publik. Tambah/ubah: admin dan operator. Hapus: admin.
 * Aturan bisnisnya ada di MasterDataService, dipakai bersama Web\SumberDanaController.
 */
class SumberDanaController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function index(): JsonResponse
    {
        return response()->json(SumberDana::all());
    }

    public function store(SumberDanaRequest $request): JsonResponse
    {
        return response()->json($this->masterData->createSumberDana($request->validated()), 201);
    }

    public function show(SumberDana $sumberDana): JsonResponse
    {
        return response()->json($sumberDana);
    }

    public function update(SumberDanaRequest $request, SumberDana $sumberDana): JsonResponse
    {
        return response()->json($this->masterData->updateSumberDana($sumberDana, $request->validated()));
    }

    public function destroy(SumberDana $sumberDana): JsonResponse
    {
        $this->masterData->deleteSumberDana($sumberDana);

        return response()->json(['message' => 'Sumber dana berhasil dihapus']);
    }
}
