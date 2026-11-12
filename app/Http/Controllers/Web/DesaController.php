<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DesaRequest;
use App\Models\Desa;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * Simpan, ubah, dan hapus desa dari halaman master data (login sesi, khusus admin).
 * Membalas pesan siap tampil untuk halaman; aturan bisnisnya ada di MasterDataService.
 */
class DesaController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function store(DesaRequest $request): JsonResponse
    {
        $desa = $this->masterData->createDesa($request->validated());

        return response()->json(['message' => "Desa {$desa->desa} berhasil ditambahkan."], 201);
    }

    public function update(DesaRequest $request, Desa $desa): JsonResponse
    {
        $desa = $this->masterData->updateDesa($desa, $request->validated());

        return response()->json(['message' => "Desa {$desa->desa} berhasil diperbarui."]);
    }

    public function destroy(Desa $desa): JsonResponse
    {
        $this->masterData->deleteDesa($desa);

        return response()->json(['message' => "Desa {$desa->desa} berhasil dihapus."]);
    }
}
