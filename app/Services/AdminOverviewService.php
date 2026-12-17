<?php

namespace App\Services;

use App\Models\Aduan;
use App\Models\Apil;
use App\Models\AsetLain;
use App\Models\Histori;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan khusus admin: kondisi aset per status, alur aduan,
 * tren aduan 6 bulan, wilayah dengan aset rusak terbanyak,
 * aktivitas perubahan status terbaru, dan komposisi pengguna.
 * Dipakai Web\DashboardController dan Api\AdminOverviewController.
 */
class AdminOverviewService
{
    private const STATUSES = ['baik', 'perbaikan', 'rusak'];

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'assets' => [
                'lpju' => $this->statusCounts(Lpju::class),
                'rambu' => $this->statusCounts(Rambu::class),
                'apil' => $this->statusCounts(Apil::class),
                'lain' => $this->statusCounts(AsetLain::class),
            ],
            'aduan' => $this->complaintCounts(),
            'aduan_trend' => $this->complaintTrend(),
            'kecamatan_rusak' => $this->districtsWithMostBrokenAssets(),
            'activity' => $this->recentActivity(),
            'users' => [
                'admin' => User::where('role', 'admin')->count(),
                'operator' => User::where('role', 'operator')->count(),
            ],
        ];
    }

    /**
     * @param  class-string<Lpju|Rambu|Apil|AsetLain>  $model
     * @return array{baik: int, perbaikan: int, rusak: int, total: int}
     */
    private function statusCounts(string $model): array
    {
        $counts = $model::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (self::STATUSES as $status) {
            $result[$status] = (int) ($counts[$status] ?? 0);
        }
        $result['total'] = (int) $counts->sum();

        return $result;
    }

    /**
     * @return array{baru: int, dikonfirmasi: int, diproses: int, selesai: int, ditolak: int, total: int}
     */
    private function complaintCounts(): array
    {
        $counts = Aduan::query()
            ->select('status_aduan', DB::raw('COUNT(*) as total'))
            ->groupBy('status_aduan')
            ->pluck('total', 'status_aduan');

        $result = [];
        foreach (Aduan::STATUSES as $status) {
            $result[$status] = (int) ($counts[$status] ?? 0);
        }
        $result['total'] = (int) $counts->sum();

        return $result;
    }

    /**
     * @return list<array{bulan: string, masuk: int, selesai: int}>
     */
    private function complaintTrend(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(5);
        $complaints = Aduan::query()
            ->whereDate('tanggal_aduan', '>=', $start->toDateString())
            ->get(['tanggal_aduan', 'status_aduan']);

        $trend = [];
        for ($month = $start->copy(); $month->lte(Carbon::now()); $month->addMonth()) {
            $inMonth = $complaints->filter(fn (Aduan $aduan): bool => Carbon::parse($aduan->tanggal_aduan)->isSameMonth($month));
            $trend[] = [
                'bulan' => $month->format('Y-m'),
                'masuk' => $inMonth->count(),
                'selesai' => $inMonth->where('status_aduan', 'selesai')->count(),
            ];
        }

        return $trend;
    }

    /**
     * @return list<array{kecamatan: string, total: int}>
     */
    private function districtsWithMostBrokenAssets(): array
    {
        $totals = [];
        foreach ([...array_keys(config('aset.jenis')), 'aset_lain'] as $table) {
            $rows = DB::table($table)
                ->join('desa', 'desa.id', '=', "{$table}.desa_id")
                ->leftJoin('kecamatan', 'kecamatan.kode', '=', 'desa.kd_kec')
                ->where("{$table}.status", 'rusak')
                ->select('kecamatan.kecamatan')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('kecamatan.kecamatan')
                ->get();

            foreach ($rows as $row) {
                $name = $row->kecamatan ?: 'Tanpa kecamatan';
                $totals[$name] = ($totals[$name] ?? 0) + (int) $row->total;
            }
        }

        arsort($totals);

        return collect($totals)
            ->take(5)
            ->map(fn (int $total, string $kecamatan): array => ['kecamatan' => $kecamatan, 'total' => $total])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, jenis: string, kode: string, status_lama: ?string, status_baru: ?string, pengubah: ?string, tanggal: ?string}>
     */
    private function recentActivity(): array
    {
        return Histori::query()
            ->with(['aset', 'pengubah'])
            ->latest('tanggal')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(function (Histori $histori): array {
                $jenis = array_search($histori->aset_type, config('aset.jenis'), true);

                return [
                    'id' => $histori->id,
                    'jenis' => $jenis,
                    'kode' => $histori->aset?->qr_code ?? strtoupper($jenis).'-'.str_pad((string) $histori->aset_id, 4, '0', STR_PAD_LEFT),
                    'status_lama' => $histori->status_lama,
                    'status_baru' => $histori->status_baru,
                    'pengubah' => $histori->pengubah?->name,
                    'tanggal' => $histori->tanggal ? Carbon::parse($histori->tanggal)->toIso8601String() : null,
                ];
            })
            ->all();
    }
}
