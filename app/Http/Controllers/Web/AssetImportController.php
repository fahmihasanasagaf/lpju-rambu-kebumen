<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssetImportRequest;
use App\Models\KategoriAset;
use App\Services\AssetImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Halaman "Import Excel" (login sesi): banyak LPJU, rambu, dan APIL dari satu file dengan kolom sesuai template.
 */
class AssetImportController extends Controller
{
    public function __construct(private AssetImportService $import) {}

    public function create(): View
    {
        return view('assets.import', [
            'kolom' => AssetImportService::TEMPLATE,
            'maxBaris' => AssetImportService::MAX_BARIS,
            'kategori' => collect(config('aset.label'))->map(fn (string $label, string $jenis) => KategoriAset::namaUntuk($jenis))->all(),
            'sumberDana' => DB::table('sumber_dana')->orderBy('nama_sumber')->pluck('nama_sumber')->all(),
        ]);
    }

    public function store(AssetImportRequest $request): JsonResponse
    {
        $hasil = $this->import->import($request->file('file')->getRealPath(), $request->user());
        $rincian = collect($hasil['per_jenis'])->map(fn (int $jumlah, string $jenis) => "{$jumlah} ".config('aset.label')[$jenis])->implode(', ');

        return response()->json([
            ...$hasil,
            'message' => $hasil['diperbarui'] === 0
                ? "{$hasil['count']} aset berhasil diimport ({$rincian})."
                : "{$hasil['diperbarui']} aset diperbarui dan ".($hasil['count'] - $hasil['diperbarui'])." aset ditambahkan ({$rincian}).",
            'redirect' => route('assets.'.array_key_first($hasil['per_jenis']).'.index', ['success' => 'batch']),
        ], 201);
    }
}
