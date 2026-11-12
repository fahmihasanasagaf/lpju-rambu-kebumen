<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Histori extends Model
{
    protected $table = 'histori';

    protected $fillable = [
        'aset_type',
        'aset_id',
        'status_lama',
        'status_baru',
        'keterangan',
        'diubah_oleh',
        'penanggung_jawab_id',
        'tanggal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    public function aset()
    {
        return $this->morphTo();
    }

    public function pengubah()
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    /**
     * Operator yang bertanggung jawab atas perbaikan (yang datang memperbaiki).
     */
    public function penanggungJawab()
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }
}
