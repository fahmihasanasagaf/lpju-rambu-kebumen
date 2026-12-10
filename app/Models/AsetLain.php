<?php

namespace App\Models;

use App\Models\Concerns\RapikanRuasJalan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aset dari jenis tambahan: data dan titik di peta saja, tanpa kode QR, aduan warga, dan histori perbaikan.
 */
class AsetLain extends Model
{
    use RapikanRuasJalan;

    protected $table = 'aset_lain';

    protected $fillable = [
        'jenis_aset_id',
        'desa_id',
        'sumber_dana_id',
        'kewenangan',
        'alamat',
        'ruas_jalan',
        'latitude',
        'longitude',
        'tahun_anggaran',
        'tanggal_diterima',
        'tanggal_pasang',
        'status',
        'petugas_id',
    ];

    public function jenisAset(): BelongsTo
    {
        return $this->belongsTo(JenisAset::class);
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /** Kode tampilan, misalnya "MARKA JALAN-0007". */
    public function kode(): string
    {
        return self::kodeUntuk($this->jenisAset->nama, $this->id);
    }

    /** Kode tampilan dari nama jenis aset dan id, untuk daftar yang tidak memuat model. */
    public static function kodeUntuk(string $namaJenis, int $id): string
    {
        return mb_strtoupper($namaJenis).'-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
