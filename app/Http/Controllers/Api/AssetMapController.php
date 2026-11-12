<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AssetMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sebaran aset untuk peta, bagi pemakai API. Isi markernya disusun AssetMapService.
 */
class AssetMapController extends Controller
{
    public function __invoke(Request $request, AssetMapService $peta): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', Rule::in(array_keys(config('aset.jenis')))],
        ]);

        return response()->json($peta->markers($validated['type'] ?? null, $request->integer('limit', AssetMapService::MAX_MARKERS)));
    }
}
