<?php

namespace App\Services;

use App\Models\JenisAset;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan pemasangan dan perbaikan aset, serta kondisi aset saat ini; dipakai Web\ReportController dan Api\ReportController.
 * Tanpa filter wilayah, baris laporan per kecamatan; bila kecamatan dipilih, baris laporan per desa
 * di kecamatan tersebut (bisa dipersempit ke satu desa).
 */
class ReportService
{
    /** Status aset yang dihitung di laporan kondisi. */
    private const KONDISI = ['baik', 'rusak', 'perbaikan'];

    /**
     * @param  array{from?: ?string, to?: ?string, kecamatan?: ?string, desa?: mixed}  $filters  hasil ReportRequest
     * @return array{level: string, filters: array<string, mixed>, totals: array<string, array<string, int>>, data: mixed}
     */
    public function installationRepair(array $filters): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $kecamatan = $filters['kecamatan'] ?? null;
        $desa = isset($filters['desa']) ? (int) $filters['desa'] : null;
        [$groupColumn, $scope] = $this->areaGrouping($kecamatan, $desa);

        $installations = $this->installationCounts($groupColumn, $scope, $from, $to);
        $repairs = $this->repairCounts($groupColumn, $scope, $from, $to);

        $rows = $this->areas($kecamatan, $scope)
            ->map(fn (object $area): array => [
                'kode' => (string) $area->kode,
                'nama' => $area->nama ?: 'Nama wilayah tidak tersedia',
                'kecamatan' => $area->kecamatan ?: 'Nama kecamatan tidak tersedia',
                'pemasangan' => $this->withTotal($installations[$area->kode] ?? []),
                'perbaikan' => $this->withTotal($repairs[$area->kode] ?? []),
            ])
            ->values();

        return [
            'level' => $kecamatan === null ? 'kecamatan' : 'desa',
            'filters' => [
                'from' => $from,
                'to' => $to,
                'kecamatan' => $kecamatan,
                'desa' => $desa,
            ],
            'totals' => collect(['pemasangan', 'perbaikan'])->mapWithKeys(fn (string $group): array => [
                $group => $this->withTotal(collect(config('aset.jenis'))->map(fn (string $model, string $jenis): int => $rows->sum("{$group}.{$jenis}"))->all()),
            ])->all(),
            'data' => $rows,
        ];
    }

    /**
     * Jumlah aset per wilayah menurut status saat ini (baik, rusak, perbaikan), per jenis aset dan semua aset.
     *
     * Dengan $perRuas, baris laporan per ruas jalan di wilayah terpilih (aset tanpa ruas jalan dikumpulkan di baris terakhir).
     *
     * @param  array{kecamatan?: ?string, desa?: mixed}  $filters  hasil ReportRequest; rentang tanggal diabaikan
     * @return array{level: string, filters: array<string, mixed>, totals: array<string, array<string, int>>, data: mixed}
     */
    public function assetCondition(array $filters, bool $perRuas = false): array
    {
        $kecamatan = $filters['kecamatan'] ?? null;
        $desa = isset($filters['desa']) ? (int) $filters['desa'] : null;
        [$groupColumn, $scope] = $this->areaGrouping($kecamatan, $desa);
        $kolomGrup = fn (string $table): string => $perRuas ? "COALESCE({$table}.ruas_jalan, '')" : $groupColumn;

        $counts = [];
        foreach (array_keys(config('aset.jenis')) as $table) {
            $query = DB::table($table)
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->selectRaw("{$kolomGrup($table)} as kode")
                ->addSelect("{$table}.status")
                ->selectRaw('COUNT(*) as total')
                ->tap($scope)
                ->groupByRaw("{$kolomGrup($table)}, {$table}.status");

            foreach ($query->get() as $row) {
                $counts[$row->kode][$table][$row->status] = (int) $row->total;
            }
        }

        // Jenis aset tambahan dari Master data, berkunci "lain-{id}".
        $lain = DB::table('aset_lain')
            ->join('desa', 'desa.id', '=', 'aset_lain.desa_id')
            ->selectRaw("{$kolomGrup('aset_lain')} as kode")
            ->addSelect('aset_lain.jenis_aset_id', 'aset_lain.status')
            ->selectRaw('COUNT(*) as total')
            ->tap($scope)
            ->groupByRaw("{$kolomGrup('aset_lain')}, aset_lain.jenis_aset_id, aset_lain.status");
        foreach ($lain->get() as $row) {
            $counts[$row->kode]["lain-{$row->jenis_aset_id}"][$row->status] = (int) $row->total;
        }

        $jenisKeys = [...array_keys(config('aset.jenis')), ...JenisAset::orderBy('nama')->pluck('id')->map(fn (int $id): string => "lain-{$id}")];
        $groups = [...$jenisKeys, 'semua'];
        $baris = $perRuas ? $this->ruas(array_keys($counts), $kecamatan) : $this->areas($kecamatan, $scope);
        $rows = $baris
            ->map(function (object $area) use ($counts, $jenisKeys): array {
                $perJenis = collect($jenisKeys)->mapWithKeys(fn (string $jenis): array => [$jenis => $this->conditionCounts($counts[$area->kode][$jenis] ?? [])]);

                return [
                    'kode' => (string) $area->kode,
                    'nama' => $area->nama ?: 'Nama wilayah tidak tersedia',
                    'kecamatan' => $area->kecamatan ?: 'Nama kecamatan tidak tersedia',
                    ...$perJenis->all(),
                    'semua' => collect(self::KONDISI)->push('total')->mapWithKeys(fn (string $key): array => [$key => $perJenis->sum($key)])->all(),
                ];
            })
            ->values();

        return [
            'level' => $perRuas ? 'ruas' : ($kecamatan === null ? 'kecamatan' : 'desa'),
            'filters' => ['kecamatan' => $kecamatan, 'desa' => $desa],
            'totals' => collect($groups)->mapWithKeys(fn (string $group): array => [
                $group => collect(self::KONDISI)->push('total')->mapWithKeys(fn (string $key): array => [$key => $rows->sum("{$group}.{$key}")])->all(),
            ])->all(),
            'data' => $rows,
        ];
    }

    /**
     * Baris laporan per ruas jalan, urut nama; aset yang ruas jalannya kosong di baris terakhir.
     *
     * @param  list<string|int>  $names
     * @return Collection<int, object>
     */
    private function ruas(array $names, ?string $kecamatan): Collection
    {
        $wilayah = $kecamatan === null ? 'Semua kecamatan' : (string) DB::table('kecamatan')->where('kode', $kecamatan)->value('kecamatan');

        return collect($names)->map(fn ($nama): string => (string) $nama)
            ->sortBy(fn (string $nama): string => $nama === '' ? "\u{10FFFF}" : mb_strtolower($nama))
            ->map(fn (string $nama): object => (object) ['kode' => $nama, 'nama' => $nama === '' ? 'Ruas jalan belum diisi' : $nama, 'kecamatan' => $wilayah])
            ->values();
    }

    /**
     * @param  array<string, int>  $perStatus
     * @return array<string, int>
     */
    private function conditionCounts(array $perStatus): array
    {
        $counts = [];
        foreach (self::KONDISI as $status) {
            $counts[$status] = $perStatus[$status] ?? 0;
        }

        // Total memuat semua aset, termasuk status lama di luar tiga status di atas.
        return [...$counts, 'total' => array_sum($perStatus)];
    }

    /**
     * Kunci pengelompokan (kode kecamatan, atau id desa saat kecamatan dipilih) dan filter wilayahnya.
     *
     * @return array{0: string, 1: callable(Builder): void}
     */
    private function areaGrouping(?string $kecamatan, ?int $desa): array
    {
        $scope = function (Builder $query) use ($kecamatan, $desa): void {
            if ($kecamatan !== null) {
                $query->where('desa.kd_kec', $kecamatan);
            }
            if ($desa !== null) {
                $query->where('desa.id', $desa);
            }
        };

        return [$kecamatan === null ? 'desa.kd_kec' : 'desa.id', $scope];
    }

    /**
     * Baris laporan: semua kecamatan, atau desa di kecamatan terpilih.
     *
     * @param  callable(Builder): void  $scope
     * @return Collection<int, object>
     */
    private function areas(?string $kecamatan, callable $scope): Collection
    {
        return $kecamatan === null
            ? DB::table('kecamatan')
                ->select('kode', 'kecamatan as nama', 'kecamatan')
                ->orderBy('kecamatan')
                ->get()
            : DB::table('desa')
                ->join('kecamatan', 'kecamatan.kode', '=', 'desa.kd_kec')
                ->select('desa.id as kode', 'desa.desa as nama', 'kecamatan.kecamatan')
                ->tap($scope)
                ->orderBy('desa.desa')
                ->get();
    }

    /**
     * @param  callable(Builder): void  $scope
     * @return array<string, array<string, int>>
     */
    private function installationCounts(string $groupColumn, callable $scope, ?string $from, ?string $to): array
    {
        $counts = [];
        foreach (array_keys(config('aset.jenis')) as $table) {
            $query = DB::table($table)
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->select("{$groupColumn} as kode")
                ->selectRaw('COUNT(*) as total')
                ->whereNotNull("{$table}.tanggal_pasang")
                ->tap($scope)
                ->groupBy($groupColumn);
            $this->applyDateRange($query, "{$table}.tanggal_pasang", $from, $to);

            foreach ($query->get() as $row) {
                $counts[$row->kode][$table] = (int) $row->total;
            }
        }

        return $counts;
    }

    /**
     * @param  callable(Builder): void  $scope
     * @return array<string, array<string, int>>
     */
    private function repairCounts(string $groupColumn, callable $scope, ?string $from, ?string $to): array
    {
        $counts = [];
        foreach (config('aset.jenis') as $table => $model) {
            $query = DB::table('histori')
                ->join($table, function ($join) use ($table, $model): void {
                    $join->on("{$table}.id", '=', 'histori.aset_id')
                        ->where('histori.aset_type', '=', $model);
                })
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->select("{$groupColumn} as kode")
                ->selectRaw('COUNT(*) as total')
                ->where('histori.status_baru', 'perbaikan')
                ->tap($scope)
                ->groupBy($groupColumn);
            $this->applyDateRange($query, 'histori.tanggal', $from, $to);

            foreach ($query->get() as $row) {
                $counts[$row->kode][$table] = (int) $row->total;
            }
        }

        return $counts;
    }

    /**
     * Jumlah per jenis aset (jenis tanpa data diisi 0) ditambah total semua jenis.
     *
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private function withTotal(array $counts): array
    {
        $perJenis = [];
        foreach (array_keys(config('aset.jenis')) as $jenis) {
            $perJenis[$jenis] = $counts[$jenis] ?? 0;
        }

        return [...$perJenis, 'total' => array_sum($perJenis)];
    }

    private function applyDateRange(Builder $query, string $column, ?string $from, ?string $to): void
    {
        if ($from !== null) {
            $query->whereDate($column, '>=', $from);
        }

        if ($to !== null) {
            $query->whereDate($column, '<=', $to);
        }
    }
}
