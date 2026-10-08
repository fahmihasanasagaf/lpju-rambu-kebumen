<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to', 'before_or_equal:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
        ]);

        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $installations = $this->installationCounts($from, $to);
        $repairs = $this->repairCounts($from, $to);

        $rows = DB::table('kecamatan')
            ->select('kode', 'kecamatan')
            ->orderBy('kecamatan')
            ->get()
            ->map(function (object $district) use ($installations, $repairs): array {
                $installation = $installations[$district->kode] ?? ['lpju' => 0, 'rambu' => 0];
                $repair = $repairs[$district->kode] ?? ['lpju' => 0, 'rambu' => 0];

                return [
                    'kode' => $district->kode,
                    'kecamatan' => $district->kecamatan ?: 'Nama kecamatan tidak tersedia',
                    'pemasangan' => [
                        'lpju' => $installation['lpju'],
                        'rambu' => $installation['rambu'],
                        'total' => $installation['lpju'] + $installation['rambu'],
                    ],
                    'perbaikan' => [
                        'lpju' => $repair['lpju'],
                        'rambu' => $repair['rambu'],
                        'total' => $repair['lpju'] + $repair['rambu'],
                    ],
                ];
            })
            ->values();

        return response()->json([
            'filters' => [
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ],
            'totals' => [
                'pemasangan' => [
                    'lpju' => $rows->sum('pemasangan.lpju'),
                    'rambu' => $rows->sum('pemasangan.rambu'),
                    'total' => $rows->sum('pemasangan.total'),
                ],
                'perbaikan' => [
                    'lpju' => $rows->sum('perbaikan.lpju'),
                    'rambu' => $rows->sum('perbaikan.rambu'),
                    'total' => $rows->sum('perbaikan.total'),
                ],
            ],
            'data' => $rows,
        ]);
    }

    /**
     * @return array<string, array{lpju: int, rambu: int}>
     */
    private function installationCounts(?string $from, ?string $to): array
    {
        $counts = [];
        foreach ([['lpju', 'lpju'], ['rambu', 'rambu']] as [$table, $type]) {
            $query = DB::table($table)
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->select('desa.kd_kec as kode')
                ->selectRaw('COUNT(*) as total')
                ->whereNotNull("{$table}.tanggal_pasang")
                ->groupBy('desa.kd_kec');
            $this->applyDateRange($query, "{$table}.tanggal_pasang", $from, $to);

            foreach ($query->get() as $row) {
                $counts[$row->kode] ??= ['lpju' => 0, 'rambu' => 0];
                $counts[$row->kode][$type] = (int) $row->total;
            }
        }

        return $counts;
    }

    /**
     * @return array<string, array{lpju: int, rambu: int}>
     */
    private function repairCounts(?string $from, ?string $to): array
    {
        $counts = [];
        foreach ([['lpju', 'lpju', Lpju::class], ['rambu', 'rambu', Rambu::class]] as [$table, $type, $model]) {
            $query = DB::table('histori')
                ->join($table, function ($join) use ($table, $model): void {
                    $join->on("{$table}.id", '=', 'histori.aset_id')
                        ->where('histori.aset_type', '=', $model);
                })
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->select('desa.kd_kec as kode')
                ->selectRaw('COUNT(*) as total')
                ->where('histori.status_baru', 'perbaikan')
                ->groupBy('desa.kd_kec');
            $this->applyDateRange($query, 'histori.tanggal', $from, $to);

            foreach ($query->get() as $row) {
                $counts[$row->kode] ??= ['lpju' => 0, 'rambu' => 0];
                $counts[$row->kode][$type] = (int) $row->total;
            }
        }

        return $counts;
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
