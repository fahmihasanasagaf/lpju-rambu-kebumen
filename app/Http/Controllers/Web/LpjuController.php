<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssetBatchRequest;
use App\Http\Requests\AssetRequest;
use App\Http\Resources\AssetInternalResource;
use App\Models\Lpju;
use App\Services\AssetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman inventaris LPJU (login sesi): daftar, tambah, detail, edit, beserta data dan simpan untuk halaman itu.
 * Rambu dan APIL mewarisi kelas ini dan mengganti model, validasi, view, dan labelnya; logikanya ada di AssetService.
 */
class LpjuController extends Controller
{
    /** @var array{key: string, label: string, nama: string} */
    protected array $jenis = ['key' => 'lpju', 'label' => 'LPJU', 'nama' => 'lampu penerangan jalan umum'];

    /** @var class-string<Model> */
    protected string $model = Lpju::class;

    /** @var class-string<AssetRequest> */
    protected string $request = AssetRequest::class;

    /** Folder view; APIL memakai view LPJU karena kolomnya sama. */
    protected string $views = 'assets.lpju';

    public function __construct(protected AssetService $assets) {}

    public function index(): View
    {
        return view("{$this->views}.index", ['jenis' => $this->jenis]);
    }

    public function create(): View
    {
        return view("{$this->views}.create", ['jenis' => $this->jenis]);
    }

    /**
     * Halaman "Tambah per ruas jalan": beberapa titik aset di satu ruas jalan sekaligus.
     */
    public function createBatch(): View
    {
        return view('assets.batch', ['jenis' => $this->jenis]);
    }

    public function show(string $id): View
    {
        return view("{$this->views}.show", ['id' => $id, 'jenis' => $this->jenis]);
    }

    public function edit(string $id): View
    {
        return view("{$this->views}.edit", ['id' => $id, 'jenis' => $this->jenis]);
    }

    /**
     * Daftar aset untuk tabel halaman (berhalaman dan terfilter), atau daftar tahun anggaran untuk filter.
     */
    public function list(Request $request): JsonResponse
    {
        if ($request->input('distinct') === 'tahun_anggaran') {
            return response()->json(['data' => $this->assets->budgetYears($this->model)]);
        }

        $filters = $request->only(['search', 'status', 'tahun_anggaran', 'jenis_rambu']);

        return response()->json($this->assets->paginate($this->model, $filters, $request->integer('per_page', 15)));
    }

    public function detail(string $id): JsonResponse
    {
        return response()->json((new AssetInternalResource($this->assets->find($this->model, $id)))->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $asset = $this->assets->create($this->model, app($this->request)->validated(), $request->file('foto'), $request->user());

        return response()->json(['id' => $asset->id, 'message' => "{$this->jenis['label']} {$asset->qr_code} berhasil ditambahkan."], 201);
    }

    public function storeBatch(AssetBatchRequest $batch): JsonResponse
    {
        $assets = $this->assets->createMany($this->model, app($this->request)->validated(), $batch->validated('titik'), $batch->user());
        $codes = $assets->pluck('qr_code');
        $range = $codes->count() > 1 ? "{$codes->first()} s.d. {$codes->last()}" : $codes->first();

        return response()->json(['count' => $codes->count(), 'codes' => $codes, 'message' => "{$codes->count()} {$this->jenis['label']} berhasil ditambahkan ({$range})."], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $asset = $this->model::findOrFail($id);
        $asset = $this->assets->update($asset, app($this->request)->validated(), $request->file('foto'), $request->user());

        return response()->json(['id' => $asset->id, 'message' => "{$this->jenis['label']} {$asset->qr_code} berhasil diperbarui."]);
    }

    public function destroy(string $id): JsonResponse
    {
        $asset = $this->model::findOrFail($id);
        $this->assets->delete($asset);

        return response()->json(['message' => "{$this->jenis['label']} {$asset->qr_code} berhasil dihapus."]);
    }
}
