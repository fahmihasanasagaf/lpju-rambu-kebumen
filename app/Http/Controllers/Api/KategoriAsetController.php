<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriAsetRequest;
use App\Models\KategoriAset;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API kategori aset (jenis LPJU, rambu, APIL). Daftar untuk admin dan operator; ubah data khusus admin.
 */
class KategoriAsetController extends Controller
{
    public function __construct(private MasterDataService $masterData) {}

    public function index(Request $request): JsonResponse
    {
        $query = KategoriAset::query()->orderBy('jenis')->orderBy('id');
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->input('jenis'));
        }

        return response()->json($query->get(['id', 'jenis', 'induk_id', 'nama']));
    }

    public function store(KategoriAsetRequest $request): JsonResponse
    {
        return response()->json($this->masterData->createKategoriAset($request->validated()), 201);
    }

    public function update(KategoriAsetRequest $request, KategoriAset $kategoriAset): JsonResponse
    {
        return response()->json($this->masterData->updateKategoriAset($kategoriAset, $request->validated()));
    }

    public function destroy(KategoriAset $kategoriAset): JsonResponse
    {
        $this->masterData->deleteKategoriAset($kategoriAset);

        return response()->json(['message' => "Kategori {$kategoriAset->nama} berhasil dihapus"]);
    }
}
