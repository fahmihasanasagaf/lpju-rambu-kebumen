<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WorkOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API ringkasan kerja harian admin dan operator, untuk pemakai API. Isinya disusun WorkOverviewService.
 */
class WorkOverviewController extends Controller
{
    public function __construct(private WorkOverviewService $overview) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json($this->overview->summary($request->user()));
    }

    /**
     * Satu halaman antrean untuk satu tahap aduan.
     */
    public function queuePage(string $status): JsonResponse
    {
        return response()->json($this->overview->queuePage($status));
    }
}
