<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AduanService;
use Illuminate\Http\JsonResponse;

/**
 * Pelacakan status aduan oleh warga lewat nomor aduan, untuk pemakai API.
 * Isi yang aman untuk publik disusun AduanService::publicStatus.
 */
class ComplaintStatusController extends Controller
{
    public function __invoke(string $kode, AduanService $aduan): JsonResponse
    {
        return response()->json($aduan->publicStatus($kode));
    }
}
