<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AsetLainRequest;
use App\Models\AsetLain;
use App\Models\JenisAset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data aset dari jenis tambahan (misalnya marka jalan) yang dibuat admin di Master data (login sesi).
 * Lebih sederhana dari LPJU/rambu/APIL: tanpa foto, kode QR, aduan, dan histori.
 */
class AsetLainController extends Controller
{
    public function index(JenisAset $jenisAset): View
    {
        return view('assets.lain.index', ['jenisAset' => $jenisAset]);
    }

    public function list(Request $request, JenisAset $jenisAset): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $assets = $jenisAset->aset()->with(['desa.kecamatan', 'jenisAset'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $builder) => $builder
                ->where('alamat', 'like', "%{$search}%")
                ->orWhere('ruas_jalan', 'like', "%{$search}%")
                ->orWhereHas('desa', fn (Builder $desa) => $desa->where('desa', 'like', "%{$search}%")
                    ->orWhereHas('kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%")))))
            ->when($request->query('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->query('kewenangan'), fn (Builder $query, string $kewenangan) => $kewenangan === 'kosong' ? $query->whereNull('kewenangan') : $query->where('kewenangan', $kewenangan))
            ->when($request->query('titik') === 'kosong', fn (Builder $query) => $query->whereNull('latitude'))
            ->when($request->query('titik') === 'ada', fn (Builder $query) => $query->whereNotNull('latitude'))
            ->latest('id')
            ->paginate(15);
        $assets->getCollection()->each(fn (AsetLain $asset) => $asset->setAttribute('kode', $asset->kode()));

        return response()->json($assets);
    }

    public function create(JenisAset $jenisAset): View
    {
        return view('assets.lain.form', ['jenisAset' => $jenisAset, 'aset' => null]);
    }

    public function edit(JenisAset $jenisAset, AsetLain $aset): View
    {
        $this->ensureBelongs($jenisAset, $aset);

        return view('assets.lain.form', ['jenisAset' => $jenisAset, 'aset' => $aset]);
    }

    public function store(AsetLainRequest $request, JenisAset $jenisAset): JsonResponse
    {
        $aset = $jenisAset->aset()->create([...$request->validated(), 'petugas_id' => $request->user()->id]);

        return response()->json(['message' => "{$jenisAset->nama} berhasil ditambahkan.", 'id' => $aset->id], 201);
    }

    public function update(AsetLainRequest $request, JenisAset $jenisAset, AsetLain $aset): JsonResponse
    {
        $this->ensureBelongs($jenisAset, $aset);
        $aset->update($request->validated());

        return response()->json(['message' => "{$jenisAset->nama} berhasil diperbarui."]);
    }

    public function destroy(JenisAset $jenisAset, AsetLain $aset): JsonResponse
    {
        $this->ensureBelongs($jenisAset, $aset);
        $aset->delete();

        return response()->json(['message' => "{$jenisAset->nama} {$aset->kode()} berhasil dihapus."]);
    }

    /** Aset di URL harus milik jenis aset di URL yang sama. */
    private function ensureBelongs(JenisAset $jenisAset, AsetLain $aset): void
    {
        abort_unless($aset->jenis_aset_id === $jenisAset->id, 404);
    }
}
