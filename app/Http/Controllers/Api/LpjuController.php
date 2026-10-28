<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetInternalResource;
use App\Http\Resources\AssetPublicResource;
use App\Models\Histori;
use App\Models\Lpju;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LpjuController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $query = Lpju::with(['desa.kecamatan'])->orderBy('id');

        if ($request->input('distinct') === 'tahun_anggaran') {
            return response()->json(['data' => Lpju::whereNotNull('tahun_anggaran')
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
            fn (Lpju $lpju): array => (new AssetPublicResource($lpju))->resolve()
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
            $data['foto'] = $request->file('foto')->store('foto/lpju', 'public');
        }

        // Kode QR diturunkan dari id hasil insert, bukan max(id) + 1,
        // agar request bersamaan tidak menghasilkan kode yang bentrok.
        $lpju = DB::transaction(function () use ($data): Lpju {
            $lpju = Lpju::create($data);
            $lpju->update(['qr_code' => 'LPJU-'.str_pad((string) $lpju->id, 4, '0', STR_PAD_LEFT)]);

            return $lpju;
        });

        return response()->json(
            (new AssetInternalResource($lpju->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve(),
            201
        );
    }

    public function show(string $id)
    {
        return response()->json(
            (new AssetInternalResource(
                Lpju::with([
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
        $lpju = Lpju::findOrFail($id);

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

        $statusLama = $lpju->status;
        $keteranganHistori = $data['keterangan_histori'] ?? null;
        unset($data['keterangan_histori']);

        DB::transaction(function () use ($request, $lpju, $data, $statusLama, $keteranganHistori) {
            $oldFoto = $lpju->foto;
            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store('foto/lpju', 'public');
            }

            $lpju->update($data);

            if ($statusLama !== $lpju->status) {
                Histori::create([
                    'aset_type' => Lpju::class,
                    'aset_id' => $lpju->id,
                    'status_lama' => $statusLama,
                    'status_baru' => $lpju->status,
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
            (new AssetInternalResource($lpju->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve()
        );
    }

    public function destroy(string $id)
    {
        DB::transaction(fn () => Lpju::findOrFail($id)->delete());

        return response()->json([
            'message' => 'Data LPJU berhasil dihapus',
        ]);
    }
}
