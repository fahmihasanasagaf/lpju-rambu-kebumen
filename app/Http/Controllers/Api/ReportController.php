<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Laporan pemasangan dan perbaikan aset. Tanpa filter wilayah, baris laporan per kecamatan;
 * bila kecamatan dipilih, baris laporan per desa di kecamatan tersebut (bisa dipersempit ke satu desa).
 */
class ReportController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to', 'before_or_equal:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
            'kecamatan' => ['nullable', 'string', 'required_with:desa', Rule::exists('kecamatan', 'kode')],
            'desa' => [
                'nullable', 'integer',
                Rule::exists('desa', 'id')->where('kd_kec', (string) $request->input('kecamatan')),
            ],
        ], [
            'desa.exists' => 'Desa tidak berada di kecamatan yang dipilih.',
        ]);

        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $kecamatan = $filters['kecamatan'] ?? null;
        $desa = isset($filters['desa']) ? (int) $filters['desa'] : null;

        // Kunci pengelompokan: kode kecamatan, atau id desa saat kecamatan dipilih.
        $groupColumn = $kecamatan === null ? 'desa.kd_kec' : 'desa.id';
        $scope = function (Builder $query) use ($kecamatan, $desa): void {
            if ($kecamatan !== null) {
                $query->where('desa.kd_kec', $kecamatan);
            }
            if ($desa !== null) {
                $query->where('desa.id', $desa);
            }
        };

        $installations = $this->installationCounts($groupColumn, $scope, $from, $to);
        $repairs = $this->repairCounts($groupColumn, $scope, $from, $to);

        $areas = $kecamatan === null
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

        $rows = $areas
            ->map(fn (object $area): array => [
                'kode' => (string) $area->kode,
                'nama' => $area->nama ?: 'Nama wilayah tidak tersedia',
                'kecamatan' => $area->kecamatan ?: 'Nama kecamatan tidak tersedia',
                'pemasangan' => $this->withTotal($installations[$area->kode] ?? []),
                'perbaikan' => $this->withTotal($repairs[$area->kode] ?? []),
            ])
            ->values();

        return response()->json([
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
        ]);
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
