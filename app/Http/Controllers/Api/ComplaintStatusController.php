<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aduan;
use App\Models\Rambu;
use Illuminate\Http\JsonResponse;

/**
 * Pelacakan status aduan oleh warga lewat nomor aduan.
 *
 * Nomor aduan berurutan sehingga mudah ditebak, jadi yang dikirim hanya data
 * yang aman untuk publik: tanpa identitas pelapor, isi laporan, foto, maupun
 * catatan internal petugas.
 */
class ComplaintStatusController extends Controller
{
    public function __invoke(string $kode): JsonResponse
    {
        $id = preg_match('/^(?:aduan-?)?0*(\d{1,10})$/i', trim($kode), $match) ? (int) $match[1] : null;
        $aduan = $id ? Aduan::with(['aset.desa.kecamatan', 'histories'])->find($id) : null;

        abort_if($aduan === null, 404, 'Nomor aduan tidak ditemukan. Periksa kembali nomor pada bukti laporan Anda.');

        $jenis = $aduan->aset_type === Rambu::class ? 'rambu' : 'lpju';
        $tahapan = $aduan->histories
            ->sortBy('id')
            ->map(fn ($history): array => ['status' => $history->status_baru, 'waktu' => $history->created_at?->toIso8601String()])
            ->prepend(['status' => 'baru', 'waktu' => $aduan->created_at?->toIso8601String()])
            ->values();

        return response()->json([
            'kode' => 'ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT),
            'status' => $aduan->status_aduan,
            'kategori' => $aduan->kategori_aduan,
            'tanggal_aduan' => $aduan->tanggal_aduan,
            'aset' => $aduan->aset ? [
                'jenis' => $jenis,
                'kode' => $aduan->aset->qr_code ?: strtoupper($jenis).'-'.str_pad((string) $aduan->aset->id, 4, '0', STR_PAD_LEFT),
                'alamat' => $aduan->aset->alamat,
                'kecamatan' => $aduan->aset->desa?->kecamatan?->kecamatan,
            ] : null,
            'tahapan' => $tahapan,
        ]);
    }
}
