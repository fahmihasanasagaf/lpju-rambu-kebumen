<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SumberDanaRequest;
use App\Models\SumberDana;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * Simpan, ubah, dan hapus sumber dana dari halaman master data (login sesi, khusus admin).
 * Membalas pesan siap tampil untuk halaman; aturan bisnisnya ada di MasterDataService.
 */
class SumberDanaController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function store(SumberDanaRequest $request): JsonResponse
    {
        $sumberDana = $this->masterData->createSumberDana($request->validated());

        return response()->json(['message' => "Sumber dana {$sumberDana->nama_sumber} berhasil ditambahkan."], 201);
    }

    public function update(SumberDanaRequest $request, SumberDana $sumberDana): JsonResponse
    {
        $sumberDana = $this->masterData->updateSumberDana($sumberDana, $request->validated());

        return response()->json(['message' => "Sumber dana {$sumberDana->nama_sumber} berhasil diperbarui."]);
    }

    public function destroy(SumberDana $sumberDana): JsonResponse
    {
        $this->masterData->deleteSumberDana($sumberDana);

        return response()->json(['message' => "Sumber dana {$sumberDana->nama_sumber} berhasil dihapus."]);
    }
}
