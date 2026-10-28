<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetInternalResource;
use App\Http\Resources\AssetPublicResource;
use App\Models\Histori;
use App\Models\Rambu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RambuController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        if ($request->input('distinct') === 'tahun_anggaran') {
            return response()->json(['data' => Rambu::whereNotNull('tahun_anggaran')
                ->distinct()
                ->orderByDesc('tahun_anggaran')
                ->pluck('tahun_anggaran')
                ->all()]);
        }

        $query = Rambu::with(['desa.kecamatan'])->orderBy('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('qr_code', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhere('jenis_rambu', 'like', "%{$search}%")
                    ->orWhereHas('desa.kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('tahun_anggaran')) {
            $query->where('tahun_anggaran', $request->integer('tahun_anggaran'));
        }

        if ($request->filled('jenis_rambu')) {
            $query->where('jenis_rambu', 'like', '%'.$request->string('jenis_rambu')->toString().'%');
        }

        $assets = $query->paginate($perPage)->through(
            fn (Rambu $rambu): array => (new AssetPublicResource($rambu))->resolve()
        );

        return response()->json($assets);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'desa_id' => 'required|integer|exists:desa,id',
            'sumber_dana_id' => 'required|integer|exists:sumber_dana,id',
            'jenis_rambu' => ['required', 'string', 'max:255', Rule::in(self::kategoriJenis())],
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
            $data['foto'] = $request->file('foto')->store('foto/rambu', 'public');
        }

        // Kode QR diturunkan dari id hasil insert, bukan max(id) + 1,
        // agar request bersamaan tidak menghasilkan kode yang bentrok.
        $rambu = DB::transaction(function () use ($data): Rambu {
            $rambu = Rambu::create($data);
            $rambu->update(['qr_code' => 'RAMBU-'.str_pad((string) $rambu->id, 4, '0', STR_PAD_LEFT)]);

            return $rambu;
        });

        return response()->json(
            (new AssetInternalResource($rambu->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve(),
            201
        );
    }

    public function show(string $id)
    {
        return response()->json(
            (new AssetInternalResource(
                Rambu::with([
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
        $rambu = Rambu::findOrFail($id);

        $data = $request->validate([
            'desa_id' => 'sometimes|integer|exists:desa,id',
            'sumber_dana_id' => 'sometimes|integer|exists:sumber_dana,id',
            'jenis_rambu' => $this->jenisRambuRule($rambu),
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

        $statusLama = $rambu->status;
        $keteranganHistori = $data['keterangan_histori'] ?? null;
        unset($data['keterangan_histori']);

        DB::transaction(function () use ($request, $rambu, $data, $statusLama, $keteranganHistori) {
            $oldFoto = $rambu->foto;
            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store('foto/rambu', 'public');
            }

            $rambu->update($data);

            if ($statusLama !== $rambu->status) {
                Histori::create([
                    'aset_type' => Rambu::class,
                    'aset_id' => $rambu->id,
                    'status_lama' => $statusLama,
                    'status_baru' => $rambu->status,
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
            (new AssetInternalResource($rambu->load(['desa.kecamatan', 'sumberDana', 'petugas'])))->resolve()
        );
    }

    public function destroy(string $id)
    {
        DB::transaction(fn () => Rambu::findOrFail($id)->delete());

        return response()->json([
            'message' => 'Data Rambu berhasil dihapus',
        ]);
    }

    /**
     * Daftar kategori jenis rambu yang disepakati (config/rambu-jenis.php).
     *
     * @return array<int, string>
     */
    private static function kategoriJenis(): array
    {
        return array_values((array) config('rambu-jenis.kategori', []));
    }

    /**
     * Validasi jenis_rambu saat edit: kategori baru, atau nilai lama record ini
     * supaya data yang tersimpan tetap bisa disimpan ulang tanpa diubah.
     *
     * @return array<int, mixed>
     */
    private function jenisRambuRule(Rambu $rambu): array
    {
        $allowed = self::kategoriJenis();
        if (filled($rambu->jenis_rambu)) {
            $allowed[] = $rambu->jenis_rambu;
        }

        return ['sometimes', 'string', 'max:255', Rule::in($allowed)];
    }
}
