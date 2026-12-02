<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\JenisAsetRequest;
use App\Models\JenisAset;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

/**
 * Simpan, ubah, dan hapus jenis aset tambahan dari halaman master data (login sesi, khusus admin).
 */
class JenisAsetController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function store(JenisAsetRequest $request): JsonResponse
    {
        $jenisAset = JenisAset::create($request->validated());

        return response()->json(['message' => "Jenis aset {$jenisAset->nama} berhasil ditambahkan. Datanya ada di menu Data Aset."], 201);
    }

    public function update(JenisAsetRequest $request, JenisAset $jenisAset): JsonResponse
    {
        $jenisAset->update($request->validated());

        return response()->json(['message' => "Jenis aset {$jenisAset->nama} berhasil diperbarui."]);
    }

    public function destroy(JenisAset $jenisAset): JsonResponse
    {
        $this->masterData->deleteJenisAset($jenisAset);

        return response()->json(['message' => "Jenis aset {$jenisAset->nama} berhasil dihapus."]);
    }
}
