<?php

namespace App\Models;

use App\Models\Concerns\CleansUpAssetRelations;
use App\Models\Concerns\RapikanRuasJalan;
use Illuminate\Database\Eloquent\Model;

class Rambu extends Model
{
    use CleansUpAssetRelations, RapikanRuasJalan;

    protected $table = 'rambu';

    protected $fillable = [
        'desa_id',
        'sumber_dana_id',
        'kewenangan',
        'jenis_rambu',
        'alamat',
        'ruas_jalan',
        'latitude',
        'longitude',
        'foto',
        'qr_code',
        'tahun_anggaran',
        'tanggal_diterima',
        'tanggal_pasang',
        'status',
        'petugas_id',
    ];

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public function sumberDana()
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function aduan()
    {
        return $this->morphMany(Aduan::class, 'aset');
    }

    /**
     * Aduan warga yang belum selesai (baru, dikonfirmasi, atau diproses).
     */
    public function aduanTerbuka()
    {
        return $this->morphMany(Aduan::class, 'aset')->whereIn('status_aduan', Aduan::STATUS_TERBUKA);
    }

    /**
     * Aduan yang belum dikonfirmasi petugas, untuk lencana merah di marker.
     */
    public function aduanBaru()
    {
        return $this->morphMany(Aduan::class, 'aset')->where('status_aduan', 'baru');
    }

    public function histori()
    {
        return $this->morphMany(Histori::class, 'aset');
    }
}
