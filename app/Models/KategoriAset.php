<?php

namespace App\Models;

use Database\Factories\KategoriAsetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Kategori di dalam satu jenis aset (misalnya "Rambu peringatan" untuk rambu), dikelola admin di Master data.
 * Nama kategori disimpan apa adanya di kolom jenis_lpju, jenis_rambu, atau jenis_apil pada tabel asetnya.
 */
class KategoriAset extends Model
{
    /** @use HasFactory<KategoriAsetFactory> */
    use HasFactory;

    protected $table = 'kategori_aset';

    protected $fillable = ['jenis', 'nama'];

    /** Kolom pada tabel aset yang menyimpan nama kategori, per jenis aset. */
    public const KOLOM = [
        'lpju' => 'jenis_lpju',
        'rambu' => 'jenis_rambu',
        'apil' => 'jenis_apil',
    ];

    /**
     * Nama kategori satu jenis aset, urut sesuai urutan dibuat.
     *
     * @return list<string>
     */
    public static function namaUntuk(string $jenis): array
    {
        return static::where('jenis', $jenis)->orderBy('id')->pluck('nama')->all();
    }

    /**
     * Jumlah aset yang memakai kategori ini; yang masih dipakai tidak boleh dihapus atau dipindah jenis.
     */
    public function assetCount(): int
    {
        return config('aset.jenis')[$this->jenis]::where(self::KOLOM[$this->jenis], $this->nama)->count();
    }
}
