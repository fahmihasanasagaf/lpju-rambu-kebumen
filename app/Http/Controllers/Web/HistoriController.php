<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\HistoriRequest;
use App\Services\HistoriService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman riwayat perubahan status aset dan aduan (login sesi), beserta datanya untuk halaman itu.
 */
class HistoriController extends Controller
{
    public function index(): View
    {
        return view('history.index');
    }

    public function data(HistoriRequest $request, HistoriService $histori): JsonResponse
    {
        return response()->json($histori->paginate($request->validated()));
    }
}
