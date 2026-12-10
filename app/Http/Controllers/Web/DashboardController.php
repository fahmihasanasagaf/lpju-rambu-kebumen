<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AdminOverviewService;
use App\Services\AssetService;
use App\Services\WorkOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard admin dan operator (login sesi), beserta datanya untuk halaman itu:
 * ringkasan kerja dan antrean aduan (semua petugas), ringkasan admin (khusus admin).
 */
class DashboardController extends Controller
{
    public function index(AssetService $assets): View
    {
        return view('dashboard.index', ['kelengkapan' => $assets->kelengkapan()]);
    }

    public function work(Request $request, WorkOverviewService $overview): JsonResponse
    {
        return response()->json($overview->summary($request->user()));
    }

    public function queue(string $status, WorkOverviewService $overview): JsonResponse
    {
        return response()->json($overview->queuePage($status));
    }

    public function admin(AdminOverviewService $overview): JsonResponse
    {
        return response()->json($overview->summary());
    }
}
