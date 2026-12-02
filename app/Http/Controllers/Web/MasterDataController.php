<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman master data khusus admin: kecamatan, desa, sumber dana, jenis aset tambahan, dan kategori aset yang dipakai form aset.
 * Simpan/ubah/hapus lewat Web\KecamatanController, Web\DesaController, Web\SumberDanaController, dan Web\KategoriAsetController.
 */
class MasterDataController extends Controller
{
    public function index(): View
    {
        return view('master-data.index');
    }

    /**
     * Semua daftar sekaligus untuk halaman, sudah terurut dan lengkap dengan jumlah desa per kecamatan.
     */
    public function data(): JsonResponse
    {
        return response()->json([
            'kecamatan' => Kecamatan::withCount('desa as jumlah_desa')->orderBy('kode')->get(),
            'desa' => Desa::with('kecamatan')->orderBy('desa')->get(),
            'sumber' => SumberDana::orderBy('nama_sumber')->get(),
            // Jenis bawaan (LPJU, rambu, APIL) ikut ditampilkan agar daftarnya lengkap, tapi tidak bisa diubah atau dihapus.
            'jenis' => collect(config('aset.jenis'))
                ->map(fn (string $model, string $key): array => ['id' => "bawaan-{$key}", 'nama' => config('aset.label')[$key], 'jumlah_aset' => $model::count(), 'bawaan' => true])
                ->values()
                ->concat(JenisAset::withCount('aset as jumlah_aset')->orderBy('nama')->get()),
            'kategori' => KategoriAset::whereNull('induk_id')->with('anak.induk')->orderBy('jenis')->orderBy('id')->get()
                ->flatMap(fn (KategoriAset $utama) => [$utama, ...$utama->anak])
                ->map(fn (KategoriAset $kategori): array => [...$kategori->only(['id', 'jenis', 'induk_id', 'nama']), 'induk' => $kategori->induk?->nama, 'jumlah_aset' => $kategori->assetCount()])
                ->values(),
        ]);
    }
}
