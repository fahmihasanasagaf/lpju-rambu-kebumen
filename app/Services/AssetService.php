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
use Illuminate\Database\Query\Builder as QueryBuilder;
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
                    ->orWhere('ruas_jalan', 'like', "%{$search}%")
                    ->when($isRambu, fn (Builder $rambu) => $rambu->orWhere('jenis_rambu', 'like', "%{$search}%"))
                    ->orWhereHas('desa.kecamatan', fn (Builder $kecamatan) => $kecamatan->where('kecamatan', 'like', "%{$search}%"));
            }))
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(filled($filters['tahun_anggaran'] ?? null), fn (Builder $query) => $query->where('tahun_anggaran', (int) $filters['tahun_anggaran']))
            ->when(filled($filters['kewenangan'] ?? null), fn (Builder $query) => $filters['kewenangan'] === 'kosong' ? $query->whereNull('kewenangan') : $query->where('kewenangan', $filters['kewenangan']))
            ->when(($filters['titik'] ?? null) === 'kosong', fn (Builder $query) => $query->whereNull('latitude'))
            ->when(($filters['titik'] ?? null) === 'ada', fn (Builder $query) => $query->whereNotNull('latitude'))
            ->when($isRambu && filled($filters['jenis_rambu'] ?? null), fn (Builder $query) => $query->where('jenis_rambu', 'like', "%{$filters['jenis_rambu']}%"))
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Model $asset): array => (new AssetPublicResource($asset))->resolve());
    }

    /**
     * Daftar gabungan semua jenis aset (LPJU, rambu, APIL, dan jenis tambahan) untuk halaman Data Aset, berhalaman dan terfilter.
     * Diurutkan per jenis lalu per id; setiap baris membawa tautan detail (khusus jenis bawaan) dan edit.
     *
     * @param  array{search?: ?string, status?: ?string, kewenangan?: ?string, titik?: ?string, ruas?: ?string, foto?: ?string}  $filters  kewenangan 'kosong' = belum diisi; ruas/foto: 'kosong' atau 'ada'
     */
    public function paginateAll(array $filters, int $perPage): LengthAwarePaginator
    {
        $namaJenis = DB::table('jenis_aset')->pluck('nama', 'id');

        return $this->queryAll($filters)
            ->orderBy('aset.urutan')
            ->orderBy('aset.id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(function (object $row) use ($namaJenis): array {
                $lain = $row->jenis === 'lain';
                $nama = $lain ? (string) ($namaJenis[$row->jenis_aset_id] ?? 'Aset lain') : config("aset.label.{$row->jenis}");

                return [
                    'jenis' => $lain ? "lain-{$row->jenis_aset_id}" : $row->jenis,
                    'jenis_label' => $nama,
                    'kode' => $lain ? AsetLain::kodeUntuk($nama, (int) $row->id) : $row->kode,
                    'kategori' => $row->kategori,
                    'alamat' => $row->alamat,
                    'ruas_jalan' => $row->ruas_jalan,
                    'desa' => $row->desa,
                    'kecamatan' => $row->kecamatan,
                    'status' => $row->status,
                    'kewenangan' => $row->kewenangan,
                    'detail_url' => $lain ? null : route("assets.{$row->jenis}.show", $row->id),
                    'edit_url' => $lain ? route('assets.lain.edit', [$row->jenis_aset_id, $row->id]) : route("assets.{$row->jenis}.edit", $row->id),
                ];
            });
    }

    /**
     * Query gabungan semua jenis aset (tabel sementara "aset") beserta desa dan kecamatannya, sudah terfilter.
     *
     * @param  array{search?: ?string, status?: ?string, kewenangan?: ?string, titik?: ?string, ruas?: ?string, foto?: ?string}  $filters  kewenangan 'kosong' = belum diisi; ruas/foto: 'kosong' atau 'ada'
     */
    private function queryAll(array $filters): QueryBuilder
    {
        $kolom = ['id', 'alamat', 'ruas_jalan', 'desa_id', 'status', 'kewenangan', 'latitude'];
        $urutan = 0;
        $semua = DB::table('aset_lain')->select([DB::raw(count(config('aset.jenis')) + 1 .' as urutan'), DB::raw("'lain' as jenis"), 'jenis_aset_id', DB::raw('NULL as kode'), DB::raw('NULL as kategori'), DB::raw('NULL as foto'), ...$kolom]);
        foreach (config('aset.jenis') as $jenis => $model) {
            $semua->unionAll(DB::table((new $model)->getTable())
                ->select([DB::raw(++$urutan.' as urutan'), DB::raw("'{$jenis}' as jenis"), DB::raw('NULL as jenis_aset_id'), 'qr_code as kode', KategoriAset::KOLOM[$jenis].' as kategori', 'foto', ...$kolom]));
        }

        $search = trim((string) ($filters['search'] ?? ''));

        return DB::query()->fromSub($semua, 'aset')
            ->leftJoin('desa', 'desa.id', '=', 'aset.desa_id')
            ->leftJoin('kecamatan', 'kecamatan.kode', '=', 'desa.kd_kec')
            ->select(['aset.*', 'desa.desa as desa', 'kecamatan.kecamatan as kecamatan'])
            ->when($search !== '', fn ($query) => $query->where(fn ($builder) => $builder
                ->where('aset.kode', 'like', "%{$search}%")
                ->orWhere('aset.alamat', 'like', "%{$search}%")
                ->orWhere('aset.ruas_jalan', 'like', "%{$search}%")
                ->orWhere('desa.desa', 'like', "%{$search}%")
                ->orWhere('kecamatan.kecamatan', 'like', "%{$search}%")))
            ->when(filled($filters['status'] ?? null), fn ($query) => $query->where('aset.status', $filters['status']))
            ->when(filled($filters['kewenangan'] ?? null), fn ($query) => $filters['kewenangan'] === 'kosong' ? $query->whereNull('aset.kewenangan') : $query->where('aset.kewenangan', $filters['kewenangan']))
            ->when(($filters['ruas'] ?? null) === 'kosong', fn ($query) => $query->whereNull('aset.ruas_jalan'))
            ->when(($filters['ruas'] ?? null) === 'ada', fn ($query) => $query->whereNotNull('aset.ruas_jalan'))
            // Jenis tambahan tidak punya foto, jadi tidak ikut dihitung "belum ada foto".
            ->when(($filters['foto'] ?? null) === 'kosong', fn ($query) => $query->whereNull('aset.foto')->where('aset.jenis', '!=', 'lain'))
            ->when(($filters['titik'] ?? null) === 'kosong', fn ($query) => $query->whereNull('aset.latitude'))
            ->when(($filters['titik'] ?? null) === 'ada', fn ($query) => $query->whereNotNull('aset.latitude'));
    }

    /**
     * Berapa aset yang datanya belum lengkap, beserta filter halaman Data Aset untuk membukanya.
     *
     * @return array{total: int, kurang: list<array{label: string, jumlah: int, filter: array<string, string>}>}
     */
    public function kelengkapan(): array
    {
        $kurang = [
            ['label' => 'Belum ada titik di peta', 'filter' => ['titik' => 'kosong']],
            ['label' => 'Ruas jalan belum diisi', 'filter' => ['ruas' => 'kosong']],
            ['label' => 'Kewenangan belum diisi', 'filter' => ['kewenangan' => 'kosong']],
            ['label' => 'Belum ada foto (LPJU, rambu, APIL)', 'filter' => ['foto' => 'kosong']],
        ];

        return [
            'total' => $this->queryAll([])->count(),
            'kurang' => array_map(fn (array $item): array => [...$item, 'jumlah' => $this->queryAll($item['filter'])->count()], $kurang),
        ];
    }

    /**
     * Aset LPJU, rambu, dan APIL hasil filter Data Aset dalam bentuk baris template import (lihat AssetImportService::KOLOM),
     * ditambah kolom Kode agar file yang sudah diperbaiki bisa diunggah ulang untuk memperbarui aset yang sama.
     * Jenis tambahan tidak ikut karena import belum mendukungnya.
     *
     * @param  array{search?: ?string, status?: ?string, kewenangan?: ?string, titik?: ?string, ruas?: ?string, foto?: ?string}  $filters
     * @return list<array<string, string|float|int|null>>
     */
    public function exportRows(array $filters): array
    {
        $urutan = $this->queryAll($filters)->where('aset.jenis', '!=', 'lain')->orderBy('aset.urutan')->orderBy('aset.id')
            ->select(['aset.jenis', 'aset.id'])->get();
        $models = $urutan->groupBy('jenis')->map(fn (Collection $rows, string $jenis) => config('aset.jenis')[$jenis]::with(['desa.kecamatan', 'sumberDana'])
            ->whereIn('id', $rows->pluck('id'))->get()->keyBy('id'));
        $tanggal = fn ($value): ?string => $value ? substr((string) $value, 0, 10) : null;

        return $urutan->map(function (object $row) use ($models, $tanggal): array {
            $asset = $models[$row->jenis][$row->id];

            return [
                'Kode' => $asset->qr_code,
                'Jenis aset' => config("aset.label.{$row->jenis}"),
                'Kategori' => $asset->{KategoriAset::KOLOM[$row->jenis]},
                'Kecamatan' => $asset->desa?->kecamatan?->kecamatan,
                'Desa' => $asset->desa?->desa,
                'Alamat' => $asset->alamat,
                'Latitude' => $asset->latitude === null ? null : (float) $asset->latitude,
                'Longitude' => $asset->longitude === null ? null : (float) $asset->longitude,
                'Sumber dana' => $asset->sumberDana?->nama_sumber,
                'Tahun anggaran' => $asset->tahun_anggaran,
                'Tanggal diterima' => $tanggal($asset->tanggal_diterima),
                'Tanggal pasang' => $tanggal($asset->tanggal_pasang),
                'Kondisi' => ucfirst((string) $asset->status),
                'Kewenangan' => config("aset.kewenangan.{$asset->kewenangan}"),
                'Ruas jalan' => $asset->ruas_jalan,
            ];
        })->all();
    }

    /**
     * LPJU, rambu, dan APIL hasil filter Data Aset yang punya kode QR, untuk cetak stiker sekaligus.
     * Jenis tambahan tidak punya kode QR sehingga tidak ikut.
     *
     * @param  array{search?: ?string, status?: ?string, kewenangan?: ?string, titik?: ?string, ruas?: ?string, foto?: ?string}  $filters
     * @return array{total: int, stiker: list<array{jenis: string, id: int, kode: string}>}
     */
    public function stickerTargets(array $filters, int $limit): array
    {
        $query = $this->queryAll($filters)->where('aset.jenis', '!=', 'lain')->whereNotNull('aset.kode');

        return [
            'total' => (clone $query)->count(),
            'stiker' => $query->orderBy('aset.urutan')->orderBy('aset.id')->limit($limit)->select(['aset.jenis', 'aset.id', 'aset.kode'])->get()
                ->map(fn (object $row): array => ['jenis' => $row->jenis, 'id' => (int) $row->id, 'kode' => (string) $row->kode])->all(),
        ];
    }

    /**
     * Aset lain dalam radius beberapa meter dari titik, untuk peringatan "mungkin sudah terdata" saat menandai titik baru.
     *
     * @param  ?string  $kecuali  aset yang sedang diubah, misalnya "lpju-12" atau "lain-5"
     * @return list<array{kode: string, jenis_label: string, alamat: string, jarak: int, url: string}>
     */
    public function terdekat(float $latitude, float $longitude, ?string $kecuali = null, int $meter = 10): array
    {
        $derajat = $meter / 111_000 * 1.5;
        $namaJenis = DB::table('jenis_aset')->pluck('nama', 'id');
        $tabel = ['lain' => 'aset_lain', ...collect(config('aset.jenis'))->map(fn (string $model): string => (new $model)->getTable())->all()];
        $hasil = [];
        foreach ($tabel as $jenis => $table) {
            // Koordinat tersimpan sebagai teks; "+ 0" menjadikan kolom dan nilai pembanding angka di MySQL maupun SQLite.
            $rows = DB::table($table)->whereRaw('(latitude + 0) between (? + 0) and (? + 0)', [$latitude - $derajat, $latitude + $derajat])
                ->whereRaw('(longitude + 0) between (? + 0) and (? + 0)', [$longitude - $derajat, $longitude + $derajat])
                ->get();
            foreach ($rows as $row) {
                $jarak = (int) round($this->jarakMeter($latitude, $longitude, (float) $row->latitude, (float) $row->longitude));
                if ($jarak > $meter || "{$jenis}-{$row->id}" === $kecuali) {
                    continue;
                }
                $lain = $jenis === 'lain';
                $label = $lain ? (string) ($namaJenis[$row->jenis_aset_id] ?? 'Aset lain') : config("aset.label.{$jenis}");
                $hasil[] = [
                    'kode' => $lain ? AsetLain::kodeUntuk($label, (int) $row->id) : (string) $row->qr_code,
                    'jenis_label' => $label,
                    'alamat' => (string) $row->alamat,
                    'jarak' => $jarak,
                    'url' => $lain ? route('assets.lain.edit', [$row->jenis_aset_id, $row->id]) : route("assets.{$jenis}.show", $row->id),
                ];
            }
        }

        return collect($hasil)->sortBy('jarak')->values()->all();
    }

    private function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = M_PI / 180;
        $a = sin(($lat2 - $lat1) * $rad / 2) ** 2 + cos($lat1 * $rad) * cos($lat2 * $rad) * sin(($lng2 - $lng1) * $rad / 2) ** 2;

        return 6_371_000 * 2 * asin(min(1, sqrt($a)));
    }

    /**
     * Mengisi kewenangan semua aset yang cocok dengan filter halaman Data Aset sekaligus; mengembalikan jumlah aset yang diubah.
     *
     * @param  array{search?: ?string, status?: ?string, kewenangan?: ?string, titik?: ?string, ruas?: ?string, foto?: ?string}  $filters  kewenangan 'kosong' = belum diisi; ruas/foto: 'kosong' atau 'ada'
     */
    public function aturKewenanganSemua(array $filters, string $kewenangan): int
    {
        $tabel = ['lain' => 'aset_lain', ...collect(config('aset.jenis'))->map(fn (string $model): string => (new $model)->getTable())->all()];
        $aset = $this->queryAll($filters)->select(['aset.jenis', 'aset.id'])->get()->groupBy('jenis');

        return DB::transaction(function () use ($aset, $tabel, $kewenangan): int {
            $diubah = 0;
            foreach ($aset as $jenis => $rows) {
                foreach ($rows->pluck('id')->chunk(1000) as $ids) {
                    $diubah += DB::table($tabel[$jenis])->whereIn('id', $ids)->update(['kewenangan' => $kewenangan, 'updated_at' => now()]);
                }
            }

            return $diubah;
        });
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
