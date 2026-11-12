<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aduan;
use App\Models\Apil;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class SummaryController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $totalLpju = Lpju::count();
        $totalRambu = Rambu::count();
        $totalAduan = Aduan::count();
        $selesai = Aduan::where('status_aduan', 'selesai')->count();
        $bulanIni = Carbon::now()->startOfMonth();

        return response()->json([
            'total_lpju' => $totalLpju,
            'total_rambu' => $totalRambu,
            'total_apil' => Apil::count(),
            'total_aduan' => $totalAduan,
            'selesai' => $selesai,
            'persentase_selesai' => $totalAduan ? (int) round(($selesai / $totalAduan) * 100) : 0,
            'perlu_ditindak' => Aduan::whereIn('status_aduan', Aduan::STATUS_TERBUKA)->count(),
            'lpju_baru_bulan_ini' => Lpju::where('created_at', '>=', $bulanIni)->count(),
            'rambu_baru_bulan_ini' => Rambu::where('created_at', '>=', $bulanIni)->count(),
            'apil_baru_bulan_ini' => Apil::where('created_at', '>=', $bulanIni)->count(),
        ]);
    }
}
