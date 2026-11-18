<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\NamaJalanRequest;
use App\Services\NamaJalanService;
use Illuminate\Http\JsonResponse;

/**
 * API nama jalan dan desa dari koordinat (OpenStreetMap), untuk mengisi alamat aset otomatis.
 */
class NamaJalanController extends Controller
{
    public function __invoke(NamaJalanRequest $request, NamaJalanService $namaJalan): JsonResponse
    {
        return response()->json($namaJalan->cari((float) $request->validated('lat'), (float) $request->validated('lng')));
    }
}
