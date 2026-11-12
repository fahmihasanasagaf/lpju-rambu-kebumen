<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HistoriRequest;
use App\Models\Histori;
use App\Services\HistoriService;
use Illuminate\Http\JsonResponse;

/**
 * API riwayat perubahan status aset dan aduan, untuk pemakai API. Penyusunannya di HistoriService.
 */
class HistoriController extends Controller
{
    public function index(HistoriRequest $request, HistoriService $histori): JsonResponse
    {
        return response()->json($histori->paginate($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Histori::with(['aset', 'pengubah'])->findOrFail($id));
    }
}
