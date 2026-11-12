<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman laporan pemasangan dan perbaikan per wilayah (login sesi), beserta datanya untuk halaman itu.
 */
class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index');
    }

    public function data(ReportRequest $request, ReportService $laporan): JsonResponse
    {
        return response()->json($laporan->installationRepair($request->validated()));
    }
}
