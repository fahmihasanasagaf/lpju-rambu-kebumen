<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AturKewenanganRequest;
use App\Models\JenisAset;
use App\Services\AssetImportService;
use App\Services\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Data Aset (login sesi): semua jenis aset dalam satu daftar; jenis tertentu dibuka lewat pilihan jenis aset.
 */
class AssetListController extends Controller
{
    /** Batas stiker sekali cetak agar halaman cetak tetap ringan (50 lembar A4). */
    private const MAX_STIKER = 300;

    public function __construct(protected AssetService $assets) {}

    public function index(): View
    {
        $tambah = collect(config('aset.label'))->map(fn (string $label, string $key): array => ['label' => $label, 'url' => route("assets.{$key}.create")])->values()
            ->concat(JenisAset::orderBy('nama')->get()->map(fn (JenisAset $jenis): array => ['label' => $jenis->nama, 'url' => route('assets.lain.create', $jenis)]));

        return view('assets.index', ['tambah' => $tambah]);
    }

    public function list(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'status', 'kewenangan', 'titik', 'ruas', 'foto']);

        return response()->json($this->assets->paginateAll($filters, $request->integer('per_page', 15)));
    }

    /**
     * Mengisi kewenangan semua aset yang sedang tampil menurut filter (bukan hanya halaman ini).
     */
    public function aturKewenangan(AturKewenanganRequest $request): JsonResponse
    {
        $data = $request->validated();
        $jumlah = $this->assets->aturKewenanganSemua($data, $data['kewenangan_baru']);

        return response()->json(['message' => "Kewenangan {$jumlah} aset diubah menjadi ".config("aset.kewenangan.{$data['kewenangan_baru']}").'.', 'jumlah' => $jumlah]);
    }

    /**
     * Baris Excel aset hasil filter (dibuat menjadi file .xlsx di browser), dengan kolom Kode untuk diunggah ulang lewat Import.
     */
    public function export(Request $request): JsonResponse
    {
        $rows = $this->assets->exportRows($request->only(['search', 'status', 'kewenangan', 'titik', 'ruas', 'foto']));
        if (count($rows) > AssetImportService::MAX_BARIS) {
            return response()->json(['message' => 'Hasil filter lebih dari '.AssetImportService::MAX_BARIS.' aset. Persempit filternya, misalnya per kecamatan.'], 422);
        }

        return response()->json(['kolom' => ['Kode', ...AssetImportService::TEMPLATE], 'data' => $rows]);
    }

    /**
     * Halaman cetak stiker QR untuk aset hasil filter (A4, 6 stiker 8x8 cm per halaman).
     */
    public function stiker(Request $request): View
    {
        $hasil = $this->assets->stickerTargets($request->only(['search', 'status', 'kewenangan', 'titik', 'ruas', 'foto']), self::MAX_STIKER);

        return view('assets.stiker', [...$hasil, 'max' => self::MAX_STIKER, 'versi' => (string) filemtime(resource_path('views/qr/sticker.blade.php'))]);
    }
}
