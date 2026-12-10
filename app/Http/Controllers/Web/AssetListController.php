<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\JenisAset;
use App\Services\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Data Aset (login sesi): semua jenis aset dalam satu daftar; jenis tertentu dibuka lewat pilihan jenis aset.
 */
class AssetListController extends Controller
{
    public function __construct(protected AssetService $assets) {}

    public function index(): View
    {
        $tambah = collect(config('aset.label'))->map(fn (string $label, string $key): array => ['label' => $label, 'url' => route("assets.{$key}.create")])->values()
            ->concat(JenisAset::orderBy('nama')->get()->map(fn (JenisAset $jenis): array => ['label' => $jenis->nama, 'url' => route('assets.lain.create', $jenis)]));

        return view('assets.index', ['tambah' => $tambah]);
    }

    public function list(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'status', 'kewenangan', 'titik']);

        return response()->json($this->assets->paginateAll($filters, $request->integer('per_page', 15)));
    }
}
