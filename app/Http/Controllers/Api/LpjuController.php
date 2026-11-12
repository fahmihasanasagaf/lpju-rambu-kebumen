<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetInternalResource;
use App\Http\Resources\AssetPublicResource;
use App\Models\Histori;
use App\Models\Lpju;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data aset lampu: LPJU, dan APIL lewat ApilController yang mewarisi kelas ini
 * karena kolomnya sama. Rambu punya controller sendiri karena ada kolom jenis rambu.
 */
class LpjuController extends Controller
{
    /** @var class-string<Model> */
    protected string $model = Lpju::class;

    /** Kunci jenis aset: awalan kode QR (LPJU-0001), folder foto, dan teks pesan. */
    protected string $jenis = 'lpju';

    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $query = $this->model::with(['desa.kecamatan'])->orderBy('id');

        if ($request->input('distinct') === 'tahun_anggaran') {
            return response()->json(['data' => $this->model::whereNotNull('tahun_anggaran')
                ->distinct()
                ->orderByDesc('tahun_anggaran')
                ->pluck('tahun_anggaran')
                ->all()]);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('qr_code', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhereHas('desa.kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('tahun_anggaran')) {
            $query->where('tahun_anggaran', $request->integer('tahun_anggaran'));
        }

        $assets = $query->paginate($perPage)->through(
            fn (Model $asset): array => (new AssetPublicResource($asset))->resolve()
        );

        return response()->json($assets);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'desa_id' => 'required|integer|exists:desa,id',
            'sumber_dana_id' => 'required|integer|exists:sumber_dana,id',
            'alamat' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'tahun_anggaran' => 'nullable|integer',
            'tanggal_diterima' => 'nullable|date',
            'tanggal_pasang' => 'nullable|date',
            'status' => 'nullable|in:baik,rusak,perbaikan',
        ], [
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
        ]);

        $data['petugas_id'] = $request->user()->id;
        $data['status'] ??= 'baik';

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store("foto/{$this->jenis}", 'public');
        }

        // Kode QR diturunkan dari id hasil insert, bukan max(id) + 1,
        // agar request bersamaan tidak menghasilkan kode yang bentrok.
        $asset = DB::transaction(function () use ($data): Model {
            $asset = $this->model::create($data);
            $asset->update(['qr_code' => strtoupper($this->jenis).'-'.str_pad((string) $asset->id, 4, '0', STR_PAD_LEFT)]);

            return $asset;
        });

        return response()->json(
            (new AssetInternalResource($asset->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve(),
            201
        );
    }

    public function show(string $id)
    {
        return response()->json(
            (new AssetInternalResource(
                $this->model::with([
                    'desa.kecamatan',
                    'sumberDana',
                    'petugas',
                    'aduan',
                    'histori',
                ])->findOrFail($id)
            ))->resolve()
        );
    }

    public function update(Request $request, string $id)
    {
        $asset = $this->model::findOrFail($id);

        $data = $request->validate([
            'desa_id' => 'sometimes|integer|exists:desa,id',
            'sumber_dana_id' => 'sometimes|integer|exists:sumber_dana,id',
            'alamat' => 'sometimes|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'tahun_anggaran' => 'nullable|integer',
            'tanggal_diterima' => 'nullable|date',
            'tanggal_pasang' => 'nullable|date',
            'status' => 'sometimes|in:baik,rusak,perbaikan',
            'keterangan_histori' => 'nullable|string|max:255',
        ], [
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
        ]);

        $statusLama = $asset->status;
        $keteranganHistori = $data['keterangan_histori'] ?? null;
        unset($data['keterangan_histori']);

        DB::transaction(function () use ($request, $asset, $data, $statusLama, $keteranganHistori) {
            $oldFoto = $asset->foto;
            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store("foto/{$this->jenis}", 'public');
            }

            $asset->update($data);

            if ($statusLama !== $asset->status) {
                Histori::create([
                    'aset_type' => $this->model,
                    'aset_id' => $asset->id,
                    'status_lama' => $statusLama,
                    'status_baru' => $asset->status,
                    'keterangan' => $keteranganHistori,
                    'diubah_oleh' => $request->user()->id,
                    'tanggal' => now(),
                ]);
            }

            if ($request->hasFile('foto') && $oldFoto) {
                Storage::disk('public')->delete($oldFoto);
            }
        });

        return response()->json(
            (new AssetInternalResource($asset->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve()
        );
    }

    public function destroy(string $id)
    {
        DB::transaction(fn () => $this->model::findOrFail($id)->delete());

        return response()->json([
            'message' => 'Data '.strtoupper($this->jenis).' berhasil dihapus',
        ]);
    }
}
