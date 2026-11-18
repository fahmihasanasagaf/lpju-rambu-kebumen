<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

/**
 * API laporan per wilayah (pemasangan-perbaikan dan kondisi aset), untuk pemakai API. Perhitungannya di ReportService.
 */
class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, ReportService $laporan): JsonResponse
    {
        return response()->json($laporan->installationRepair($request->validated()));
    }

    /**
     * Jumlah aset per wilayah menurut kondisi saat ini (baik, rusak, perbaikan).
     */
    public function condition(ReportRequest $request, ReportService $laporan): JsonResponse
    {
        return response()->json($laporan->assetCondition($request->validated()));
    }
}
