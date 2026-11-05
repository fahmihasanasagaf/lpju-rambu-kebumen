<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master data kecamatan. Baca: admin dan operator (form aset, filter, laporan). Tambah/ubah/hapus: admin.
 * Desa menunjuk kecamatan lewat kode, jadi kode dikunci dan kecamatan tidak bisa dihapus selama masih punya desa.
 */
class KecamatanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Kecamatan::all());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:2', Rule::unique('kecamatan', 'kode')],
            'kecamatan' => 'required|string|max:255',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        $kecamatan = Kecamatan::create($data);

        return response()->json($kecamatan, 201);
    }

    public function show(string $id): JsonResponse
    {
        $kecamatan = Kecamatan::with('desa')->findOrFail($id);

        return response()->json($kecamatan);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $kecamatan = Kecamatan::findOrFail($id);

        $data = $request->validate([
            'kode' => ['sometimes', 'string', 'max:2', Rule::unique('kecamatan', 'kode')->ignore($kecamatan->id)],
            'kecamatan' => 'sometimes|string|max:255',
            'latitude' => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        // Desa menunjuk kecamatan lewat kode, jadi kode tidak boleh berubah selama masih ada desa.
        if (isset($data['kode']) && $data['kode'] !== $kecamatan->kode && $kecamatan->desa()->exists()) {
            return response()->json([
                'message' => "Kode kecamatan {$kecamatan->kecamatan} tidak dapat diubah karena masih dipakai desa.",
            ], 422);
        }

        $kecamatan->update($data);

        return response()->json($kecamatan);
    }

    public function destroy(string $id): JsonResponse
    {
        $kecamatan = Kecamatan::findOrFail($id);
        $desaCount = $kecamatan->desa()->count();

        if ($desaCount > 0) {
            return response()->json([
                'message' => "Kecamatan {$kecamatan->kecamatan} masih memiliki {$desaCount} desa, sehingga tidak dapat dihapus.",
            ], 422);
        }

        $kecamatan->delete();

        return response()->json(['message' => 'Kecamatan berhasil dihapus']);
    }
}
