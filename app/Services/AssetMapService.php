<?php

namespace App\Services;

use App\Http\Resources\AssetPublicResource;
use App\Models\Apil;
use App\Models\AsetLain;
use App\Models\Lpju;
use App\Models\Rambu;

/**
 * Data peta aset yang aman untuk publik, dipakai landing, form aduan, panel peta internal (lewat Web\PetaController)
 * dan pemakai API (lewat Api\AssetMapController dan Api\PublicAssetController).
 */
class AssetMapService
{
    public const MAX_MARKERS = 5000;

    /**
     * Sebaran aset berkoordinat: hanya field marker, tanpa data internal. Terpisah dari daftar
     * berhalaman agar peta tetap menerima seluruh aset (dibatasi MAX_MARKERS).
     *
     * @param  string|null  $jenis  satu jenis aset, atau null untuk semua jenis
     * @return array{data: list<array<string, mixed>>, total: int, total_lpju: int, total_rambu: int, total_apil: int, truncated: bool}
     */
    public function markers(?string $jenis = null, int $limit = self::MAX_MARKERS): array
    {
        $limit = min(max($limit, 1), self::MAX_MARKERS);
        $models = config('aset.jenis');
        $markers = [];
        $totalBerkoordinat = 0;

        foreach ($jenis ? [$jenis => $models[$jenis]] : $models as $key => $model) {
            $query = $model::query()->whereNotNull('latitude')->whereNotNull('longitude');
            $totalBerkoordinat += (clone $query)->count();

            $kurang = $limit - count($markers);
            if ($kurang < 1) {
                continue;
            }

            $rows = $query->with(['desa.kecamatan'])->withCount(['aduanTerbuka', 'aduanBaru'])->orderBy('id')->take($kurang)->get();
            foreach ($rows as $asset) {
                $markers[] = [
                    'id' => $asset->id,
                    'jenis' => $key,
                    'qr_code' => $asset->qr_code,
                    'jenis_rambu' => $asset->jenis_rambu ?? null,
                    'jenis_apil' => $asset->jenis_apil ?? null,
                    'jenis_lpju' => $asset->jenis_lpju ?? null,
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

        return [
            'data' => $markers,
            'total' => $totalBerkoordinat,
            'total_lpju' => Lpju::count(),
            'total_rambu' => Rambu::count(),
            'total_apil' => Apil::count(),
            'truncated' => count($markers) < $totalBerkoordinat,
        ];
    }

    /**
     * Aset dari jenis tambahan Master data yang berkoordinat, untuk peta panel petugas saja (tidak untuk peta publik,
     * karena jenis ini tidak bisa diadukan warga).
     *
     * @return list<array<string, mixed>>
     */
    public function otherMarkers(): array
    {
        return AsetLain::with(['jenisAset', 'desa.kecamatan'])->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderBy('id')->take(self::MAX_MARKERS)->get()
            ->map(fn (AsetLain $asset): array => [
                'id' => $asset->id,
                'jenis' => "lain-{$asset->jenis_aset_id}",
                'jenis_aset' => $asset->jenisAset->nama,
                'kode' => $asset->kode(),
                'alamat' => $asset->alamat,
                'latitude' => $asset->latitude,
                'longitude' => $asset->longitude,
                'status' => $asset->status,
                'tahun_anggaran' => $asset->tahun_anggaran,
                'aduan_terbuka' => 0,
                'aduan_baru' => 0,
                'desa' => ['kd_kec' => $asset->desa?->kd_kec, 'desa' => $asset->desa?->desa, 'kecamatan' => $asset->desa?->kecamatan?->kecamatan],
            ])
            ->all();
    }

    /**
     * Satu aset dalam bentuk publik, misalnya saat warga membuka form aduan dari QR stiker.
     *
     * @return array<string, mixed>
     */
    public function publicAsset(string $jenis, string $id): array
    {
        $model = config('aset.jenis')[$jenis] ?? abort(404);
        $asset = $model::with(['desa.kecamatan'])->withCount(['aduanTerbuka', 'aduanBaru'])->findOrFail($id);

        return (new AssetPublicResource($asset))->resolve();
    }
}
