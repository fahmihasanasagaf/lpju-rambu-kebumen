<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman laporan per wilayah: aktivitas pemasangan-perbaikan atau kondisi aset (login sesi), beserta datanya untuk halaman itu.
 */
class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index');
    }

    public function data(ReportRequest $request, ReportService $laporan): JsonResponse
    {
        $filters = $request->validated();

        return response()->json(match ($request->validated('jenis_laporan')) {
            'kondisi' => $laporan->assetCondition($filters),
            'ruas' => $laporan->assetCondition($filters, perRuas: true),
            default => $laporan->installationRepair($filters),
        });
    }
}
