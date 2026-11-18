<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriAsetRequest;
use App\Models\KategoriAset;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * Simpan, ubah, dan hapus kategori aset dari halaman master data (login sesi, khusus admin).
 * Aturan bisnisnya (ganti nama ikut aset, larangan hapus bila dipakai) ada di MasterDataService.
 */
class KategoriAsetController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function store(KategoriAsetRequest $request): JsonResponse
    {
        $kategori = $this->masterData->createKategoriAset($request->validated());

        return response()->json(['message' => "Kategori {$kategori->nama} berhasil ditambahkan."], 201);
    }

    public function update(KategoriAsetRequest $request, KategoriAset $kategoriAset): JsonResponse
    {
        $kategori = $this->masterData->updateKategoriAset($kategoriAset, $request->validated());

        return response()->json(['message' => "Kategori {$kategori->nama} berhasil diperbarui."]);
    }

    public function destroy(KategoriAset $kategoriAset): JsonResponse
    {
        $this->masterData->deleteKategoriAset($kategoriAset);

        return response()->json(['message' => "Kategori {$kategoriAset->nama} berhasil dihapus."]);
    }
}
