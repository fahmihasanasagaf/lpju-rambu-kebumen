<?php

namespace App\Services;

use App\Http\Resources\AssetPublicResource;
use App\Models\AsetLain;
use App\Models\Histori;
use App\Models\KategoriAset;
use App\Models\Rambu;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Logika aset LPJU, Rambu, dan APIL yang dipakai bersama controller Web (halaman panel)
 * dan controller Api (aplikasi lain). Jenis aset ditentukan dari kelas modelnya (config/aset.php).
 */
class AssetService
{
    /**
     * Daftar aset berhalaman dengan filter pencarian, status, tahun anggaran, dan jenis rambu.
     *
     * @param  class-string<Model>  $model
     * @param  array{search?: ?string, status?: ?string, tahun_anggaran?: mixed, jenis_rambu?: ?string, titik?: ?string, kewenangan?: ?string}  $filters  titik: 'ada' atau 'kosong' (koordinat)
     */
    public function paginate(string $model, array $filters, int $perPage): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $isRambu = $model === Rambu::class;

        return $model::with(['desa.kecamatan'])
            ->orderBy('id')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $builder) use ($search, $isRambu): void {
                $builder->where('qr_code', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->when($isRambu, fn (Builder $rambu) => $rambu->orWhere('jenis_rambu', 'like', "%{$search}%"))
                    ->orWhereHas('desa.kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%"));
            }))
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(filled($filters['tahun_anggaran'] ?? null), fn (Builder $query) => $query->where('tahun_anggaran', (int) $filters['tahun_anggaran']))
            ->when(filled($filters['kewenangan'] ?? null), fn (Builder $query) => $query->where('kewenangan', $filters['kewenangan']))
            ->when(($filters['titik'] ?? null) === 'kosong', fn (Builder $query) => $query->whereNull('latitude'))
            ->when(($filters['titik'] ?? null) === 'ada', fn (Builder $query) => $query->whereNotNull('latitude'))
            ->when($isRambu && filled($filters['jenis_rambu'] ?? null), fn (Builder $query) => $query->where('jenis_rambu', 'like', "%{$filters['jenis_rambu']}%"))
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Model $asset): array => (new AssetPublicResource($asset))->resolve());
    }

    /**
     * Tahun anggaran yang pernah dipakai, terbaru lebih dulu, untuk pilihan filter.
     *
     * @param  class-string<Model>  $model
     * @return list<int>
     */
    public function budgetYears(string $model): array
    {
        return $model::whereNotNull('tahun_anggaran')->distinct()->orderByDesc('tahun_anggaran')->pluck('tahun_anggaran')->all();
    }

    /**
     * Satu aset lengkap dengan relasi untuk halaman detail dan form edit.
     *
     * @param  class-string<Model>  $model
     */
    public function find(string $model, string $id): Model
    {
        return $model::with(['desa.kecamatan', 'sumberDana', 'petugas', 'aduan', 'histori.penanggungJawab:id,name'])->findOrFail($id);
    }

    /**
     * @param  class-string<Model>  $model
     */
    public function create(string $model, array $data, ?UploadedFile $foto, User $petugas): Model
    {
        if ($foto) {
            $data['foto'] = $foto->store('foto/'.$this->jenis($model), 'public');
        }

        return $this->store($model, $data, $petugas)->load(['desa.kecamatan', 'sumberDana', 'petugas']);
    }

    /**
     * Menyimpan satu aset beserta kode QR-nya, tanpa foto dan tanpa memuat relasi (dipakai juga oleh import Excel).
     *
     * @param  class-string<Model>  $model
     */
    public function store(string $model, array $data, User $petugas): Model
    {
        $jenis = $this->jenis($model);
        $data['petugas_id'] = $petugas->id;
        $data['status'] ??= 'baik';

        // Kode QR diturunkan dari id hasil insert, bukan max(id) + 1,
        // agar request bersamaan tidak menghasilkan kode yang bentrok.
        return DB::transaction(function () use ($model, $data, $jenis): Model {
            $asset = $model::create($data);
            $asset->update(['qr_code' => strtoupper($jenis).'-'.str_pad((string) $asset->id, 4, '0', STR_PAD_LEFT)]);

            return $asset;
        });
    }

    /**
     * Beberapa aset di satu ruas jalan; setiap titik membawa jenis aset, kategori, koordinat, dan datanya sendiri.
     * Semua tersimpan atau tidak sama sekali.
     *
     * @param  list<array<string, mixed>>  $titik  hasil RuasJalanRequest (data awal sudah digabung per titik)
     * @return Collection<int, Model>
     */
    public function createOnRoad(array $titik, User $petugas): Collection
    {
        $fotoTersimpan = [];

        try {
            return DB::transaction(fn (): Collection => collect($titik)->map(function (array $point) use ($petugas, &$fotoTersimpan): Model {
                $data = collect($point)->except(['jenis', 'kategori', 'foto'])->all();
                // Jenis tambahan dari Master data: tanpa kategori, foto, dan kode QR.
                if (str_starts_with($point['jenis'], 'lain-')) {
                    return AsetLain::create([...$data, 'jenis_aset_id' => (int) substr($point['jenis'], 5), 'petugas_id' => $petugas->id]);
                }
                $data[KategoriAset::KOLOM[$point['jenis']]] = $point['kategori'] ?? null;

                $asset = $this->create(config('aset.jenis')[$point['jenis']], $data, $point['foto'] ?? null, $petugas);
                $fotoTersimpan[] = $asset->foto;

                return $asset;
            }));
        } catch (\Throwable $e) {
            // Data dibatalkan semua, jadi foto yang sudah terunggah ikut dihapus agar tidak jadi file yatim.
            Storage::disk('public')->delete(array_filter($fotoTersimpan));
            throw $e;
        }
    }

    /**
     * Mengubah aset; perubahan status dicatat di histori, foto lama dihapus bila diganti.
     * Status berubah menjadi perbaikan wajib menyebut operator penanggung jawab perbaikan.
     *
     * @throws ValidationException bila status menjadi perbaikan tanpa penanggung jawab
     */
    public function update(Model $asset, array $data, ?UploadedFile $foto, User $pengubah): Model
    {
        $statusLama = $asset->status;
        $keterangan = $data['keterangan_histori'] ?? null;
        $penanggungJawabId = $data['penanggung_jawab_id'] ?? null;
        unset($data['keterangan_histori'], $data['penanggung_jawab_id']);

        $mulaiDiperbaiki = ($data['status'] ?? $statusLama) === 'perbaikan' && $statusLama !== 'perbaikan';
        if ($mulaiDiperbaiki && ! $penanggungJawabId) {
            throw ValidationException::withMessages(['penanggung_jawab_id' => ['Pilih petugas yang bertanggung jawab memperbaiki.']]);
        }

        DB::transaction(function () use ($asset, $data, $foto, $pengubah, $statusLama, $keterangan, $mulaiDiperbaiki, $penanggungJawabId): void {
            $oldFoto = $asset->foto;
            if ($foto) {
                $data['foto'] = $foto->store('foto/'.$this->jenis($asset::class), 'public');
            }

            $asset->update($data);

            if ($statusLama !== $asset->status) {
                Histori::create([
                    'aset_type' => $asset::class,
                    'aset_id' => $asset->id,
                    'status_lama' => $statusLama,
                    'status_baru' => $asset->status,
                    'keterangan' => $keterangan,
                    'diubah_oleh' => $pengubah->id,
                    'penanggung_jawab_id' => $mulaiDiperbaiki ? $penanggungJawabId : null,
                    'tanggal' => now(),
                ]);
            }

            if ($foto && $oldFoto) {
                Storage::disk('public')->delete($oldFoto);
            }
        });

        return $asset->load(['desa.kecamatan', 'sumberDana', 'petugas']);
    }

    /**
     * Aduan, histori, dan foto ikut dibersihkan oleh trait CleansUpAssetRelations di model.
     */
    public function delete(Model $asset): void
    {
        DB::transaction(fn () => $asset->delete());
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function jenis(string $model): string
    {
        return array_search($model, config('aset.jenis'), true);
    }
}
