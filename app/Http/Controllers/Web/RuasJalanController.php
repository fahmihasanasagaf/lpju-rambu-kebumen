<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RuasJalanRequest;
use App\Models\AsetLain;
use App\Models\JenisAset;
use App\Services\AssetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Tambah per ruas jalan" (login sesi): beberapa LPJU, rambu, APIL, dan jenis aset tambahan di satu ruas jalan
 * disimpan sekaligus.
 */
class RuasJalanController extends Controller
{
    public function __construct(private AssetService $assets) {}

    public function create(Request $request): View
    {
        $jenisAset = collect(config('aset.label'))
            ->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label, 'url' => "/assets/{$key}"])
            ->values()
            ->concat(JenisAset::orderBy('nama')->get()->map(fn (JenisAset $jenis): array => ['key' => "lain-{$jenis->id}", 'label' => $jenis->nama, 'url' => "/assets/lain/{$jenis->id}"]));
        $jenis = $request->query('jenis');

        return view('assets.ruas-jalan', [
            'jenisAset' => $jenisAset,
            'jenisAwal' => $jenisAset->contains('key', $jenis) ? $jenis : 'lpju',
        ]);
    }

    public function store(RuasJalanRequest $request): JsonResponse
    {
        $assets = $this->assets->createOnRoad($request->validated('titik'), $request->user());

        // Ringkasan per jenis aset: "3 LPJU (LPJU-0014 s.d. LPJU-0016), 1 Rambu (RAMBU-0009)".
        $kode = fn (Model $asset): string => $asset instanceof AsetLain ? $asset->kode() : $asset->qr_code;
        $ringkasan = $assets->groupBy(fn (Model $asset): string => $asset instanceof AsetLain ? "lain-{$asset->jenis_aset_id}" : array_search($asset::class, config('aset.jenis'), true))
            ->map(function ($group, string $jenis) use ($kode): string {
                $codes = $group->map($kode);
                $range = $codes->count() > 1 ? "{$codes->first()} s.d. {$codes->last()}" : $codes->first();
                $label = $group->first() instanceof AsetLain ? $group->first()->jenisAset->nama : config('aset.label')[$jenis];

                return "{$codes->count()} {$label} ({$range})";
            })
            ->implode(', ');

        return response()->json([
            'count' => $assets->count(),
            'codes' => $assets->map($kode),
            'message' => "{$assets->count()} aset berhasil ditambahkan: {$ringkasan}.",
        ], 201);
    }
}
