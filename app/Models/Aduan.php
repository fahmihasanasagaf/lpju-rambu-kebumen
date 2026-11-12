<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aduan extends Model
{
    /** Urutan tahapan aduan; "ditolak" menutup aduan tanpa mengubah aset. */
    public const STATUSES = ['baru', 'dikonfirmasi', 'diproses', 'selesai', 'ditolak'];

    /** Status aduan yang masih perlu ditindaklanjuti. */
    public const STATUS_TERBUKA = ['baru', 'dikonfirmasi', 'diproses'];

    /**
     * Status aset yang otomatis mengikuti tahapan aduan.
     *
     * @var array<string, string>
     */
    public const STATUS_ASET = [
        'dikonfirmasi' => 'rusak',
        'diproses' => 'perbaikan',
        'selesai' => 'baik',
    ];

    /**
     * Tahapan hanya boleh maju (boleh melompati tahap); selesai dan ditolak adalah tahap akhir.
     *
     * @var array<string, list<string>>
     */
    public const TAHAPAN_BERIKUTNYA = [
        'baru' => ['dikonfirmasi', 'diproses', 'selesai', 'ditolak'],
        'dikonfirmasi' => ['diproses', 'selesai', 'ditolak'],
        'diproses' => ['selesai'],
        'selesai' => [],
        'ditolak' => [],
    ];

    /** Kategori yang bisa dipilih pelapor pada form aduan publik. */
    public const KATEGORI = ['lampu_mati', 'kerusakan_fisik', 'rambu_tidak_jelas', 'lainnya'];

    protected $table = 'aduan';

    protected $fillable = [
        'aset_type',
        'aset_id',
        'nama_pelapor',
        'kontak_pelapor',
        'kategori_aduan',
        'deskripsi',
        'alamat_kejadian',
        'latitude',
        'longitude',
        'foto',
        'status_aduan',
        'tanggal_aduan',
        'ditindak_oleh',
        'penanggung_jawab_id',
    ];

    public function aset()
    {
        return $this->morphTo();
    }

    public function penindak()
    {
        return $this->belongsTo(User::class, 'ditindak_oleh');
    }

    public function histories()
    {
        return $this->hasMany(AduanHistory::class)->latest();
    }

    /**
     * Operator yang bertanggung jawab atas perbaikan (yang datang memperbaiki).
     */
    public function penanggungJawab()
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }
}
