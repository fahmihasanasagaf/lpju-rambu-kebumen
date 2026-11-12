<?php

namespace App\Services;

use App\Models\Aduan;
use App\Models\AduanHistory;
use App\Models\Histori;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Logika aduan warga yang dipakai bersama controller Web (halaman publik dan panel)
 * dan controller Api (aplikasi lain): daftar, kiriman warga, tahapan, dan pelacakan.
 */
class AduanService
{
    /** Relasi untuk detail aduan; penanggung jawab hanya id dan nama. */
    private const DETAIL_RELATIONS = ['aset', 'penindak', 'penanggungJawab:id,name', 'histories.pengubah', 'histories.penanggungJawab:id,name'];

    /**
     * @param  array{status_aduan?: ?string, jenis_aset?: ?string, aset_id?: mixed, terbuka?: mixed, from?: ?string, to?: ?string, search?: ?string}  $filters
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        // Kode aduan tampil sebagai ADUAN-000012, sedangkan yang tersimpan hanya id 12.
        $codeId = preg_match('/^aduan-0*(\d+)$/i', $search, $match) ? (int) $match[1] : null;

        return Aduan::with(['aset', 'penindak'])
            ->latest('tanggal_aduan')
            ->latest('id')
            ->when(filled($filters['status_aduan'] ?? null), fn (Builder $query) => $query->where('status_aduan', (string) $filters['status_aduan']))
            ->when(filled($filters['jenis_aset'] ?? null), fn (Builder $query) => $query->where('aset_type', config('aset.jenis')[$filters['jenis_aset']] ?? null))
            ->when(filled($filters['aset_id'] ?? null), fn (Builder $query) => $query->where('aset_id', (int) $filters['aset_id']))
            ->when(filter_var($filters['terbuka'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $query) => $query->whereIn('status_aduan', Aduan::STATUS_TERBUKA))
            ->when(filled($filters['from'] ?? null), fn (Builder $query) => $query->whereDate('tanggal_aduan', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $query) => $query->whereDate('tanggal_aduan', '<=', $filters['to']))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $builder) use ($search, $codeId): void {
                $term = "%{$search}%";
                $builder->where('id', 'like', $term)
                    ->orWhere('alamat_kejadian', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term)
                    ->when($codeId, fn (Builder $builder) => $builder->orWhere('id', $codeId));
            }))
            ->paginate(min(max($perPage, 1), 100));
    }

    /**
     * Kiriman warga dari form publik. Foto dihapus lagi bila penyimpanan aduan gagal.
     *
     * @param  array<string, mixed>  $data  hasil StoreAduanRequest
     */
    public function submit(array $data, ?UploadedFile $foto): Aduan
    {
        $modelClass = config('aset.jenis')[$data['jenis_aset']];
        $modelClass::findOrFail($data['aset_id']);
        $path = null;

        try {
            $path = $foto?->store('foto/aduan', 'public');

            return DB::transaction(fn () => Aduan::create([
                'aset_type' => $modelClass,
                'aset_id' => $data['aset_id'],
                'nama_pelapor' => $data['nama_pelapor'],
                'kontak_pelapor' => $data['kontak_pelapor'] ?? null,
                'kategori_aduan' => $data['kategori_aduan'],
                'deskripsi' => $data['deskripsi'],
                'alamat_kejadian' => $data['alamat_kejadian'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'foto' => $path,
                'status_aduan' => 'baru',
                // Tanggal selalu dari server: pelapor publik tidak boleh memundurkan umur aduan.
                'tanggal_aduan' => now()->toDateString(),
            ]));
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }
    }

    public function find(string $id): Aduan
    {
        return Aduan::with(self::DETAIL_RELATIONS)->findOrFail($id);
    }

    /**
     * Memindahkan aduan ke tahap berikutnya, mencatat riwayatnya, dan menyesuaikan status aset.
     * Masuk tahap diproses (mulai diperbaiki) wajib menyebut operator penanggung jawab perbaikan.
     *
     * @throws ValidationException bila tahap tujuan tidak boleh dicapai, atau penanggung jawab belum dipilih
     */
    public function changeStatus(Aduan $aduan, string $statusBaru, ?string $keterangan, User $petugas, ?int $penanggungJawabId = null): Aduan
    {
        $statusLama = $aduan->status_aduan;
        if ($statusBaru !== $statusLama && ! in_array($statusBaru, Aduan::TAHAPAN_BERIKUTNYA[$statusLama] ?? [], true)) {
            throw ValidationException::withMessages([
                'status_aduan' => ["Aduan berstatus {$statusLama} tidak dapat diubah menjadi {$statusBaru}."],
            ]);
        }

        $mulaiDiperbaiki = $statusBaru === 'diproses' && $statusLama !== 'diproses';
        if ($mulaiDiperbaiki && ! $penanggungJawabId) {
            throw ValidationException::withMessages(['penanggung_jawab_id' => ['Pilih petugas yang bertanggung jawab memperbaiki.']]);
        }

        DB::transaction(function () use ($aduan, $statusBaru, $statusLama, $keterangan, $petugas, $mulaiDiperbaiki, $penanggungJawabId): void {
            $aduan->update([
                'status_aduan' => $statusBaru,
                'ditindak_oleh' => $petugas->id,
                ...($mulaiDiperbaiki ? ['penanggung_jawab_id' => $penanggungJawabId] : []),
            ]);
            if ($statusLama === $aduan->status_aduan) {
                return;
            }

            AduanHistory::create([
                'aduan_id' => $aduan->id,
                'status_lama' => $statusLama,
                'status_baru' => $aduan->status_aduan,
                'keterangan' => $keterangan,
                'diubah_oleh' => $petugas->id,
                'penanggung_jawab_id' => $mulaiDiperbaiki ? $penanggungJawabId : null,
            ]);
            $this->syncAssetStatus($aduan, $keterangan, $petugas->id);
        });

        return $aduan->load(self::DETAIL_RELATIONS);
    }

    public function delete(Aduan $aduan): void
    {
        if ($aduan->foto) {
            Storage::disk('public')->delete($aduan->foto);
        }
        $aduan->delete();
    }

    /**
     * Status aduan untuk warga lewat nomor aduan: tanpa identitas pelapor, isi laporan, foto,
     * maupun catatan petugas. Aset diringkas tanpa petugas, sumber dana, atau koordinat.
     *
     * @return array{kode: string, status: string, kategori: ?string, tanggal_aduan: mixed, aset: ?array, tahapan: mixed}
     */
    public function publicStatus(string $kode): array
    {
        $id = preg_match('/^(?:aduan-?)?0*(\d{1,10})$/i', trim($kode), $match) ? (int) $match[1] : null;
        $aduan = $id ? Aduan::with(['aset.desa.kecamatan', 'histories'])->find($id) : null;

        abort_if($aduan === null, 404, 'Nomor aduan tidak ditemukan. Periksa kembali nomor pada bukti laporan Anda.');

        $jenis = array_search($aduan->aset_type, config('aset.jenis'), true);

        return [
            'kode' => self::code($aduan),
            'status' => $aduan->status_aduan,
            'kategori' => $aduan->kategori_aduan,
            'tanggal_aduan' => $aduan->tanggal_aduan,
            'aset' => $aduan->aset ? $this->assetSummary($aduan->aset, $jenis) : null,
            'tahapan' => $aduan->histories
                ->sortBy('id')
                ->map(fn ($history): array => ['status' => $history->status_baru, 'waktu' => $history->created_at?->toIso8601String()])
                ->prepend(['status' => 'baru', 'waktu' => $aduan->created_at?->toIso8601String()])
                ->values(),
        ];
    }

    public static function code(Aduan $aduan): string
    {
        return 'ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{jenis: string, kode: string, alamat: ?string, kecamatan: ?string}
     */
    private function assetSummary(Model $aset, string $jenis): array
    {
        return [
            'jenis' => $jenis,
            'kode' => $aset->qr_code ?: strtoupper($jenis).'-'.str_pad((string) $aset->id, 4, '0', STR_PAD_LEFT),
            'alamat' => $aset->alamat,
            'kecamatan' => $aset->desa?->kecamatan?->kecamatan,
        ];
    }

    /**
     * Tahapan aduan menggerakkan status aset (dikonfirmasi: rusak, diproses: perbaikan,
     * selesai: baik) dan mencatatnya di histori aset. Ditolak/baru tidak mengubah aset.
     */
    private function syncAssetStatus(Aduan $aduan, ?string $keterangan, int $userId): void
    {
        $statusAset = $this->assetStatusFor($aduan);
        $aset = $aduan->aset;
        if (! $statusAset || ! $aset || $aset->status === $statusAset) {
            return;
        }

        $statusLama = $aset->status;
        $aset->update(['status' => $statusAset]);

        $kode = self::code($aduan);
        Histori::create([
            'aset_type' => $aduan->aset_type,
            'aset_id' => $aduan->aset_id,
            'status_lama' => $statusLama,
            'status_baru' => $statusAset,
            'keterangan' => $keterangan ? "Dari aduan {$kode}: {$keterangan}" : "Dari aduan {$kode}",
            'diubah_oleh' => $userId,
            'penanggung_jawab_id' => $statusAset === 'perbaikan' ? $aduan->penanggung_jawab_id : null,
            'tanggal' => now(),
        ]);
    }

    /**
     * Satu aset bisa punya beberapa aduan aktif. Perbaikan yang sedang berjalan
     * didahulukan, lalu aduan terkonfirmasi; aset baru kembali baik saat aduan
     * selesai dan tidak ada lagi aduan lain yang dikonfirmasi atau diproses.
     */
    private function assetStatusFor(Aduan $aduan): ?string
    {
        if (! array_key_exists($aduan->status_aduan, Aduan::STATUS_ASET)) {
            return null;
        }

        $activeStatuses = Aduan::query()
            ->where('aset_type', $aduan->aset_type)
            ->where('aset_id', $aduan->aset_id)
            ->whereIn('status_aduan', ['dikonfirmasi', 'diproses'])
            ->pluck('status_aduan');

        return match (true) {
            $activeStatuses->contains('diproses') => Aduan::STATUS_ASET['diproses'],
            $activeStatuses->contains('dikonfirmasi') => Aduan::STATUS_ASET['dikonfirmasi'],
            default => Aduan::STATUS_ASET['selesai'],
        };
    }
}
