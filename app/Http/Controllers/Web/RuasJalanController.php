<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RuasJalanRequest;
use App\Services\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Tambah per ruas jalan" (login sesi): beberapa LPJU, rambu, dan APIL di satu ruas jalan disimpan sekaligus.
 */
class RuasJalanController extends Controller
{
    public function __construct(private AssetService $assets) {}

    public function create(Request $request): View
    {
        $jenis = $request->query('jenis');

        return view('assets.ruas-jalan', ['jenisAwal' => isset(config('aset.label')[$jenis]) ? $jenis : 'lpju']);
    }

    public function store(RuasJalanRequest $request): JsonResponse
    {
        $data = $request->safe()->except('titik');
        $assets = $this->assets->createOnRoad($data, $request->validated('titik'), $request->user());

        // Ringkasan per jenis aset: "3 LPJU (LPJU-0014 s.d. LPJU-0016), 1 Rambu (RAMBU-0009)".
        $ringkasan = $assets->groupBy(fn ($asset): string => array_search($asset::class, config('aset.jenis'), true))
            ->map(function ($group, string $jenis): string {
                $codes = $group->pluck('qr_code');
                $range = $codes->count() > 1 ? "{$codes->first()} s.d. {$codes->last()}" : $codes->first();

                return "{$codes->count()} ".config('aset.label')[$jenis]." ({$range})";
            })
            ->implode(', ');

        return response()->json([
            'count' => $assets->count(),
            'codes' => $assets->pluck('qr_code'),
            'message' => "{$assets->count()} aset berhasil ditambahkan: {$ringkasan}.",
        ], 201);
    }
}
