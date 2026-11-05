<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SumberDana;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Master data sumber dana (asal anggaran aset). Baca: publik. Tambah/ubah: admin dan operator. Hapus: admin.
 * Sumber dana yang masih dipakai aset tidak bisa dihapus.
 */
class SumberDanaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(SumberDana::all());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_sumber' => 'required|string|max:255',
        ]);

        $sumberDana = SumberDana::create($data);

        return response()->json($sumberDana, 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(SumberDana::findOrFail($id));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $sumberDana = SumberDana::findOrFail($id);

        $data = $request->validate([
            'nama_sumber' => 'sometimes|string|max:255',
        ]);

        $sumberDana->update($data);

        return response()->json($sumberDana);
    }

    public function destroy(string $id): JsonResponse
    {
        $sumberDana = SumberDana::findOrFail($id);
        $assetCount = $sumberDana->assetCount();

        if ($assetCount > 0) {
            return response()->json([
                'message' => "Sumber dana {$sumberDana->nama_sumber} masih dipakai {$assetCount} aset, sehingga tidak dapat dihapus.",
            ], 422);
        }

        $sumberDana->delete();

        return response()->json(['message' => 'Sumber dana berhasil dihapus']);
    }
}
