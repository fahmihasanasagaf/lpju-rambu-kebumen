<?php

namespace App\Services;

use App\Models\Aduan;
use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan kerja harian untuk admin dan operator: antrean aduan per tahap,
 * aset yang perlu perhatian, aktivitas pengguna, dan kinerja penanganan.
 * Dipakai Web\DashboardController dan Api\WorkOverviewController.
 */
class WorkOverviewService
{
    private const QUEUE_SIZE = 3;

    private const QUEUE_STATUSES = ['baru', 'dikonfirmasi', 'diproses'];

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        return [
            'aduan' => $this->complaintCounts(),
            'assets' => $this->assetCounts(),
            'queue' => [
                'baru' => $this->queue('baru'),
                'dikonfirmasi' => $this->queue('dikonfirmasi'),
                'diproses' => $this->queue('diproses'),
            ],
            'perlu_perhatian' => $this->assetsNeedingAttention(),
            'aktivitas_saya' => $this->recentActivityOf($user->id),
            'kinerja' => $this->performance(),
        ];
    }

    /**
     * @return array<string, int>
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
     * @return array{baik: int, perbaikan: int, rusak: int, total: int}
     */
    private function assetCounts(): array
    {
        $result = ['baik' => 0, 'perbaikan' => 0, 'rusak' => 0, 'total' => 0];
        foreach (config('aset.jenis') as $model) {
            $counts = $model::query()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
            foreach (['baik', 'perbaikan', 'rusak'] as $status) {
                $result[$status] += (int) ($counts[$status] ?? 0);
            }
            $result['total'] += (int) $counts->sum();
        }

        return $result;
    }

    /**
     * Satu halaman antrean untuk satu tahap, dipakai pagination antrean di dashboard.
     */
    /**
     * @return array{data: list<array<string, mixed>>, current_page: int, last_page: int, total: int}
     */
    public function queuePage(string $status): array
    {
        abort_unless(in_array($status, self::QUEUE_STATUSES, true), 404);

        $page = $this->queueQuery($status)->paginate(self::QUEUE_SIZE);

        return [
            'data' => $page->getCollection()->map(fn (Aduan $aduan): array => $this->queueItem($aduan))->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }

    /**
     * Halaman pertama antrean, ikut dalam ringkasan dashboard.
     *
     * @return list<array{id: int, kategori: ?string, alamat: ?string, jenis: string, aset_kode: string, tanggal_aduan: ?string, umur_hari: int}>
     */
    private function queue(string $status): array
    {
        return $this->queueQuery($status)
            ->limit(self::QUEUE_SIZE)
            ->get()
            ->map(fn (Aduan $aduan): array => $this->queueItem($aduan))
            ->all();
    }

    /**
     * Aduan terbaru lebih dulu; umur aduan tetap tampil di tiap kartu.
     *
     * @return Builder<Aduan>
     */
    private function queueQuery(string $status): Builder
    {
        return Aduan::query()
            ->with(['aset', 'penanggungJawab:id,name'])
            ->where('status_aduan', $status)
            ->latest('tanggal_aduan')
            ->latest('id');
    }

    /**
     * @return array{id: int, kategori: ?string, alamat: ?string, jenis: string, aset_kode: string, tanggal_aduan: ?string, umur_hari: int}
     */
    private function queueItem(Aduan $aduan): array
    {
        $jenis = array_search($aduan->aset_type, config('aset.jenis'), true);

        return [
            'id' => $aduan->id,
            'kategori' => $aduan->kategori_aduan,
            'alamat' => $aduan->alamat_kejadian ?: $aduan->aset?->alamat,
            'jenis' => $jenis,
            'aset_kode' => $this->assetCode($aduan->aset?->qr_code, $jenis, $aduan->aset_id),
            'tanggal_aduan' => $aduan->tanggal_aduan,
            'umur_hari' => $this->daysSince($aduan->tanggal_aduan ?? $aduan->created_at),
            'penanggung_jawab' => $aduan->penanggungJawab?->name,
        ];
    }

    /**
     * @return list<array{id: int, jenis: string, kode: string, alamat: ?string, status: string, hari: int}>
     */
    private function assetsNeedingAttention(): array
    {
        $assets = collect();
        foreach (config('aset.jenis') as $jenis => $model) {
            $rows = $model::query()->whereIn('status', ['rusak', 'perbaikan'])->get(['id', 'qr_code', 'alamat', 'status', 'updated_at']);
            $lastChanges = Histori::query()
                ->where('aset_type', $model)
                ->whereIn('aset_id', $rows->pluck('id'))
                ->selectRaw('aset_id, MAX(tanggal) as terakhir')
                ->groupBy('aset_id')
                ->pluck('terakhir', 'aset_id');

            foreach ($rows as $row) {
                $assets->push([
                    'id' => $row->id,
                    'jenis' => $jenis,
                    'kode' => $this->assetCode($row->qr_code, $jenis, $row->id),
                    'alamat' => $row->alamat,
                    'status' => $row->status,
                    'hari' => $this->daysSince($lastChanges[$row->id] ?? $row->updated_at),
                ]);
            }
        }

        // Rusak lebih dulu, lalu yang paling lama tidak berubah status.
        return $assets
            ->sortBy([fn (array $a, array $b): int => ($a['status'] === 'rusak' ? 0 : 1) <=> ($b['status'] === 'rusak' ? 0 : 1), ['hari', 'desc']])
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * Gabungan perubahan status aset dan aduan oleh pengguna ini.
     *
     * @return list<array{jenis: string, kode: string, dari: ?string, ke: ?string, waktu: ?string}>
     */
    private function recentActivityOf(int $userId): array
    {
        $assetChanges = Histori::query()
            ->with('aset')
            ->where('diubah_oleh', $userId)
            ->latest('tanggal')
            ->limit(6)
            ->get()
            ->map(function (Histori $histori): array {
                $jenis = array_search($histori->aset_type, config('aset.jenis'), true);

                return [
                    'jenis' => 'aset',
                    'kode' => $this->assetCode($histori->aset?->qr_code, $jenis, $histori->aset_id),
                    'dari' => $histori->status_lama,
                    'ke' => $histori->status_baru,
                    'waktu' => $histori->tanggal ? Carbon::parse($histori->tanggal)->toIso8601String() : null,
                ];
            });

        $complaintChanges = AduanHistory::query()
            ->where('diubah_oleh', $userId)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (AduanHistory $history): array => [
                'jenis' => 'aduan',
                'kode' => 'ADUAN-'.str_pad((string) $history->aduan_id, 6, '0', STR_PAD_LEFT),
                'dari' => $history->status_lama,
                'ke' => $history->status_baru,
                'waktu' => $history->created_at?->toIso8601String(),
            ]);

        return $assetChanges->concat($complaintChanges)
            ->sortByDesc('waktu')
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * @return array{selesai_bulan_ini: int, rata_hari_selesai: ?float, tertua_terbuka_hari: ?int}
     */
    private function performance(): array
    {
        // Satu baris per aduan (waktu pertama kali selesai) tanpa membangun model:
        // jumlahnya terus bertambah, jadi hydrate ribuan model tiap buka dashboard terlalu mahal.
        $finished = DB::table('aduan_histories')
            ->join('aduan', 'aduan.id', '=', 'aduan_histories.aduan_id')
            ->where('aduan_histories.status_baru', 'selesai')
            ->groupBy('aduan_histories.aduan_id', 'aduan.created_at')
            ->selectRaw('MIN(aduan_histories.created_at) as selesai_pada, aduan.created_at as dibuat_pada')
            ->get();

        $durations = $finished->map(fn (object $row): float => (strtotime($row->selesai_pada) - strtotime($row->dibuat_pada)) / 86400);
        $startOfMonth = Carbon::now()->startOfMonth()->getTimestamp();

        $oldestOpen = Aduan::query()->whereIn('status_aduan', Aduan::STATUS_TERBUKA)->min('tanggal_aduan');

        return [
            'selesai_bulan_ini' => $finished->filter(fn (object $row): bool => strtotime($row->selesai_pada) >= $startOfMonth)->count(),
            'rata_hari_selesai' => $durations->isEmpty() ? null : round($durations->avg(), 1),
            'tertua_terbuka_hari' => $oldestOpen ? $this->daysSince($oldestOpen) : null,
        ];
    }

    private function assetCode(?string $qrCode, string $jenis, int $id): string
    {
        return $qrCode ?: strtoupper($jenis).'-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private function daysSince(mixed $date): int
    {
        return $date ? (int) Carbon::parse($date)->startOfDay()->diffInDays(Carbon::today()) : 0;
    }
}
