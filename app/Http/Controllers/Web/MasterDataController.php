<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman master data khusus admin: data acuan kecamatan, desa, dan sumber dana yang dipakai form aset.
 * Simpan/ubah/hapus lewat Web\KecamatanController, Web\DesaController, dan Web\SumberDanaController.
 */
class MasterDataController extends Controller
{
    public function index(): View
    {
        return view('master-data.index');
    }

    /**
     * Ketiga daftar sekaligus untuk halaman, sudah terurut dan lengkap dengan jumlah desa per kecamatan.
     */
    public function data(): JsonResponse
    {
        return response()->json([
            'kecamatan' => Kecamatan::withCount('desa as jumlah_desa')->orderBy('kode')->get(),
            'desa' => Desa::with('kecamatan')->orderBy('desa')->get(),
            'sumber' => SumberDana::orderBy('nama_sumber')->get(),
        ]);
    }
}
