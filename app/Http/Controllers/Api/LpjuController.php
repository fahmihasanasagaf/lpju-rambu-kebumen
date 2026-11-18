<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssetBatchRequest;
use App\Http\Requests\AssetRequest;
use App\Http\Resources\AssetInternalResource;
use App\Models\Lpju;
use App\Services\AssetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API aset untuk pemakai API seperti aplikasi mobile (login token). Rambu dan APIL mewarisi kelas ini
 * dan hanya mengganti model, validasi, dan labelnya; logikanya ada di AssetService.
 */
class LpjuController extends Controller
{
    /** @var class-string<Model> */
    protected string $model = Lpju::class;

    /** @var class-string<AssetRequest> */
    protected string $request = AssetRequest::class;

    protected string $label = 'LPJU';

    public function __construct(protected AssetService $assets) {}

    public function index(Request $request): JsonResponse
    {
        if ($request->input('distinct') === 'tahun_anggaran') {
            return response()->json(['data' => $this->assets->budgetYears($this->model)]);
        }

        $filters = $request->only(['search', 'status', 'tahun_anggaran', 'jenis_rambu']);

        return response()->json($this->assets->paginate($this->model, $filters, $request->integer('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $asset = $this->assets->create($this->model, $this->validated(), $request->file('foto'), $request->user());

        return response()->json((new AssetInternalResource($asset))->resolve(), 201);
    }

    /**
     * Beberapa aset sejenis di satu ruas jalan sekaligus: kolom bersama + daftar titik koordinat.
     */
    public function storeBatch(AssetBatchRequest $batch): JsonResponse
    {
        $assets = $this->assets->createMany($this->model, $this->validated(), $batch->validated('titik'), $batch->user());

        return response()->json(['data' => $assets->map(fn ($asset): array => (new AssetInternalResource($asset))->resolve())], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json((new AssetInternalResource($this->assets->find($this->model, $id)))->resolve());
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $asset = $this->model::findOrFail($id);
        $asset = $this->assets->update($asset, $this->validated(), $request->file('foto'), $request->user());

        return response()->json((new AssetInternalResource($asset))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        $this->assets->delete($this->model::findOrFail($id));

        return response()->json(['message' => "Data {$this->label} berhasil dihapus"]);
    }

    /**
     * Validasi lewat Form Request milik jenis aset ini (AssetRequest atau RambuRequest).
     *
     * @return array<string, mixed>
     */
    protected function validated(): array
    {
        return app($this->request)->validated();
    }
}
