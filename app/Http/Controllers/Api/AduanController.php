<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAduanRequest;
use App\Http\Requests\UpdateAduanStatusRequest;
use App\Http\Resources\AssetPublicResource;
use App\Models\Aduan;
use App\Services\AduanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API aduan untuk pemakai API seperti aplikasi mobile. Kirim aduan: publik. Daftar, detail, dan
 * ubah tahap: admin dan operator. Hapus: admin. Logikanya ada di AduanService.
 */
class AduanController extends Controller
{
    public function __construct(private AduanService $aduan) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status_aduan', 'jenis_aset', 'aset_id', 'terbuka', 'from', 'to', 'search']);

        return response()->json($this->aduan->paginate($filters, $request->integer('per_page', 15)));
    }

    public function store(StoreAduanRequest $request): JsonResponse
    {
        $aduan = $this->aduan->submit($request->validated(), $request->file('foto'));

        // Endpoint ini publik: aset dikirim dalam bentuk whitelist agar
        // field internal (petugas_id, sumber_dana_id) tidak ikut terbuka.
        $aset = $aduan->aset()->with('desa.kecamatan')->first();

        return response()->json([
            ...$aduan->toArray(),
            'aset' => $aset ? (new AssetPublicResource($aset))->resolve() : null,
        ], 201);
    }

    public function summary(): JsonResponse
    {
        $total = Aduan::count();
        $selesai = Aduan::where('status_aduan', 'selesai')->count();

        return response()->json(['total' => $total, 'selesai' => $selesai, 'persentase_selesai' => $total ? (int) round(($selesai / $total) * 100) : 0]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->aduan->find($id));
    }

    public function update(UpdateAduanStatusRequest $request, string $id): JsonResponse
    {
        $aduan = $this->aduan->changeStatus(Aduan::findOrFail($id), $request->validated('status_aduan'), $request->validated('keterangan'), $request->user(), $request->validated('penanggung_jawab_id'));

        return response()->json($aduan);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->aduan->delete(Aduan::findOrFail($id));

        return response()->json(['message' => 'Aduan berhasil dihapus']);
    }
}
