<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sebaran aset untuk kebutuhan peta: hanya field marker, tanpa data internal.
 * Terpisah dari list paginasi agar peta tetap menerima seluruh aset berkoordinat.
 */
class AssetMapController extends Controller
{
    private const MAX_MARKERS = 5000;

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', Rule::in(['lpju', 'rambu'])],
        ]);

        $limit = min(max($request->integer('limit', self::MAX_MARKERS), 1), self::MAX_MARKERS);
        $types = isset($validated['type']) ? [$validated['type']] : ['lpju', 'rambu'];
        $models = ['lpju' => Lpju::class, 'rambu' => Rambu::class];

        $markers = [];
        $totalBerkoordinat = 0;

        foreach ($types as $jenis) {
            $query = $models[$jenis]::query();
            $totalBerkoordinat += $query->whereNotNull('latitude')->whereNotNull('longitude')->count();

            $kurang = $limit - count($markers);
            if ($kurang < 1) {
                continue;
            }

            $rows = $query->with(['desa.kecamatan'])
                ->withCount(['aduanTerbuka', 'aduanBaru'])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('id')
                ->take($kurang)
                ->get();

            foreach ($rows as $asset) {
                $markers[] = [
                    'id' => $asset->id,
                    'jenis' => $jenis,
                    'qr_code' => $asset->qr_code,
                    'jenis_rambu' => $asset->jenis_rambu ?? null,
                    'alamat' => $asset->alamat,
                    'latitude' => $asset->latitude,
                    'longitude' => $asset->longitude,
                    'status' => $asset->status,
                    'tahun_anggaran' => $asset->tahun_anggaran,
                    'foto' => $asset->foto,
                    'aduan_terbuka' => $asset->aduan_terbuka_count,
                    'aduan_baru' => $asset->aduan_baru_count,
                    'desa' => [
                        'kd_kec' => $asset->desa?->kd_kec,
                        'kd_desa' => $asset->desa?->kd_desa,
                        'desa' => $asset->desa?->desa,
                        'kec_dtks' => $asset->desa?->kec_dtks,
                        'kecamatan' => $asset->desa?->kecamatan?->kecamatan,
                    ],
                ];
            }
        }

        return response()->json([
            'data' => $markers,
            'total' => $totalBerkoordinat,
            'total_lpju' => Lpju::count(),
            'total_rambu' => Rambu::count(),
            'truncated' => count($markers) < $totalBerkoordinat,
        ]);
    }
}
