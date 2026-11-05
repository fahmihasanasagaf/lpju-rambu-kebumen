<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Master data desa/kelurahan per kecamatan. Baca: admin dan operator. Tambah/ubah/hapus: admin.
 * Desa yang masih punya aset tidak bisa dihapus.
 */
class DesaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Desa::with('kecamatan')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kd_kec' => 'required|string|max:2|exists:kecamatan,kode',
            'kd_desa' => 'nullable|string|max:4',
            'desa' => 'required|string|max:64',
            'kec_dtks' => 'nullable|string|max:32',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        $desa = Desa::create($data);

        return response()->json($desa->load('kecamatan'), 201);
    }

    public function show(string $id): JsonResponse
    {
        $desa = Desa::with('kecamatan')->findOrFail($id);

        return response()->json($desa);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $desa = Desa::findOrFail($id);

        $data = $request->validate([
            'kd_kec' => 'sometimes|string|max:2|exists:kecamatan,kode',
            'kd_desa' => 'nullable|string|max:4',
            'desa' => 'sometimes|string|max:64',
            'kec_dtks' => 'nullable|string|max:32',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        $desa->update($data);

        return response()->json($desa->load('kecamatan'));
    }

    public function destroy(string $id): JsonResponse
    {
        $desa = Desa::findOrFail($id);
        $assetCount = $desa->assetCount();

        if ($assetCount > 0) {
            return response()->json([
                'message' => "Desa {$desa->desa} masih memiliki {$assetCount} aset, sehingga tidak dapat dihapus.",
            ], 422);
        }

        $desa->delete();

        return response()->json(['message' => 'Desa berhasil dihapus']);
    }
}
