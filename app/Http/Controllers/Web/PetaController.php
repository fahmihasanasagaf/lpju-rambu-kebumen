<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AssetMapService;
use Illuminate\Http\JsonResponse;

/**
 * Data peta untuk halaman web: landing dan form aduan (publik), serta panel peta internal.
 * Hanya berisi data aset yang aman untuk publik (AssetMapService).
 */
class PetaController extends Controller
{
    public function __construct(private AssetMapService $peta) {}

    public function markers(): JsonResponse
    {
        return response()->json($this->peta->markers());
    }

    /**
     * Aset yang dibuka dari QR stiker, bila belum termuat di data peta.
     */
    public function asset(string $jenis, string $id): JsonResponse
    {
        return response()->json($this->peta->publicAsset($jenis, $id));
    }
}
