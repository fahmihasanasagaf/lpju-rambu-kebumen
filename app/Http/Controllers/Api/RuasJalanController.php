<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RuasJalanRequest;
use App\Http\Resources\AssetInternalResource;
use App\Models\AsetLain;
use App\Services\AssetService;
use Illuminate\Http\JsonResponse;

/**
 * API "Tambah per ruas jalan": beberapa LPJU, rambu, dan APIL di satu ruas jalan sekaligus.
 */
class RuasJalanController extends Controller
{
    public function __invoke(RuasJalanRequest $request, AssetService $assets): JsonResponse
    {
        $created = $assets->createOnRoad($request->validated('titik'), $request->user());

        return response()->json(['data' => $created->map(fn ($asset): array => $asset instanceof AsetLain ? [
            'jenis' => "lain-{$asset->jenis_aset_id}",
            'kode' => $asset->kode(),
            ...$asset->toArray(),
        ] : [
            'jenis' => array_search($asset::class, config('aset.jenis'), true),
            ...(new AssetInternalResource($asset))->resolve(),
        ])], 201);
    }
}
