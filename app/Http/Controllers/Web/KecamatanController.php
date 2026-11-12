<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\KecamatanRequest;
use App\Models\Kecamatan;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * Simpan, ubah, dan hapus kecamatan dari halaman master data (login sesi, khusus admin).
 * Membalas pesan siap tampil untuk halaman; aturan bisnisnya ada di MasterDataService.
 */
class KecamatanController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function store(KecamatanRequest $request): JsonResponse
    {
        $kecamatan = $this->masterData->createKecamatan($request->validated());

        return response()->json(['message' => "Kecamatan {$kecamatan->kecamatan} berhasil ditambahkan."], 201);
    }

    public function update(KecamatanRequest $request, Kecamatan $kecamatan): JsonResponse
    {
        $kecamatan = $this->masterData->updateKecamatan($kecamatan, $request->validated());

        return response()->json(['message' => "Kecamatan {$kecamatan->kecamatan} berhasil diperbarui."]);
    }

    public function destroy(Kecamatan $kecamatan): JsonResponse
    {
        $this->masterData->deleteKecamatan($kecamatan);

        return response()->json(['message' => "Kecamatan {$kecamatan->kecamatan} berhasil dihapus."]);
    }
}
