<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aset dari jenis tambahan: data dan titik di peta saja, tanpa kode QR, aduan warga, dan histori perbaikan.
 */
class AsetLain extends Model
{
    protected $table = 'aset_lain';

    protected $fillable = [
        'jenis_aset_id',
        'desa_id',
        'sumber_dana_id',
        'kewenangan',
        'alamat',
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
        return mb_strtoupper($this->jenisAset->nama).'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
