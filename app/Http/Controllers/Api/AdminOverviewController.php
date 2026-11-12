<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdminOverviewService;
use Illuminate\Http\JsonResponse;

/**
 * API ringkasan khusus admin, untuk pemakai API. Isinya disusun AdminOverviewService.
 */
class AdminOverviewController extends Controller
{
    public function __invoke(AdminOverviewService $overview): JsonResponse
    {
        return response()->json($overview->summary());
    }
}
