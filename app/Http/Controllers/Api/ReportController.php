<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

/**
 * API laporan pemasangan dan perbaikan aset per wilayah, untuk pemakai API. Perhitungannya di ReportService.
 */
class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, ReportService $laporan): JsonResponse
    {
        return response()->json($laporan->installationRepair($request->validated()));
    }
}
