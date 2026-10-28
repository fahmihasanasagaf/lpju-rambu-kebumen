<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\Lpju;
use App\Models\Rambu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HistoriController extends Controller
{
    /**
     * Histori aset dan histori aduan digabung lewat UNION di database lalu
     * dipaginasi, sehingga halaman tetap ringan walau riwayatnya ribuan baris.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'source' => ['nullable', Rule::in(['lpju', 'rambu', 'aduan'])],
            'status_baru' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $source = $filters['source'] ?? null;
        $status = $filters['status_baru'] ?? null;
        $search = trim($filters['search'] ?? '');

        $queries = [];
        if ($source !== 'aduan') {
            $queries[] = $this->assetHistoryQuery($source, $status, $search)->toBase();
        }
        if ($source === null || $source === 'aduan') {
            $queries[] = $this->complaintHistoryQuery($status, $search)->toBase();
        }
        $union = array_shift($queries);
        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        $page = DB::query()->fromSub($union, 'riwayat')
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25);

        $rows = collect($page->items());
        $assetHistories = Histori::with(['aset', 'pengubah'])
            ->findMany($rows->where('jenis', 'aset')->pluck('id'))->keyBy('id');
        $complaintHistories = AduanHistory::with(['aduan.aset', 'pengubah'])
            ->findMany($rows->where('jenis', 'aduan')->pluck('id'))->keyBy('id');

        return response()->json($page->setCollection($rows->map(fn (object $row): array => $row->jenis === 'aset'
            ? $this->assetRow($assetHistories[$row->id])
            : $this->complaintRow($complaintHistories[$row->id]))));
    }

    public function show(string $id)
    {
        return response()->json(Histori::with(['aset', 'pengubah'])->findOrFail($id));
    }

    /**
     * @return Builder<Histori>
     */
    private function assetHistoryQuery(?string $source, ?string $status, string $search): Builder
    {
        return Histori::query()
            ->select([DB::raw("'aset' as jenis"), 'id', DB::raw('COALESCE(created_at, tanggal) as waktu')])
            ->when($source, fn (Builder $query) => $query->where('aset_type', $source === 'rambu' ? Rambu::class : Lpju::class))
            ->when($status, fn (Builder $query) => $query->where('status_baru', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('keterangan', 'like', "%{$search}%")
                    ->orWhereHasMorph('aset', [Lpju::class, Rambu::class], fn (Builder $asset) => $asset->where('qr_code', 'like', "%{$search}%"));
            }));
    }

    /**
     * @return Builder<AduanHistory>
     */
    private function complaintHistoryQuery(?string $status, string $search): Builder
    {
        $complaintId = preg_match('/^(?:aduan-?)?0*(\d+)$/i', $search, $match) ? (int) $match[1] : null;

        return AduanHistory::query()
            ->select([DB::raw("'aduan' as jenis"), 'id', 'created_at as waktu'])
            ->when($status, fn (Builder $query) => $query->where('status_baru', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search, $complaintId): void {
                $query->where('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('aduan', fn (Builder $aduan) => $aduan->where('alamat_kejadian', 'like', "%{$search}%")->orWhere('deskripsi', 'like', "%{$search}%"))
                    ->when($complaintId, fn (Builder $query) => $query->orWhere('aduan_id', $complaintId));
            }));
    }

    /**
     * @return array<string, mixed>
     */
    private function assetRow(Histori $history): array
    {
        $type = $history->aset_type === Rambu::class ? 'rambu' : 'lpju';

        return array_merge($history->toArray(), [
            'source' => $type,
            'code' => strtoupper($type).'-'.str_pad((string) $history->aset_id, 4, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function complaintRow(AduanHistory $history): array
    {
        return array_merge($history->toArray(), [
            'source' => 'aduan',
            'code' => 'ADUAN-'.str_pad((string) $history->aduan_id, 6, '0', STR_PAD_LEFT),
            'tanggal' => $history->created_at,
        ]);
    }
}
