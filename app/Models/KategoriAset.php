<?php

namespace App\Models;

use Database\Factories\KategoriAsetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori di dalam satu jenis aset (misalnya "Rambu peringatan" untuk rambu), dikelola admin di Master data.
 * Boleh punya sub-kategori satu tingkat: LPJU "Panel surya" berisi "2 in 1" dan "3 in 1".
 *
 * Aset menyimpan nama lengkap kategori paling bawah ("Biasa" atau "Panel surya 3 in 1") di kolom
 * jenis_lpju, jenis_rambu, atau jenis_apil pada tabel asetnya.
 */
class KategoriAset extends Model
{
    /** @use HasFactory<KategoriAsetFactory> */
    use HasFactory;

    protected $table = 'kategori_aset';

    protected $fillable = ['jenis', 'induk_id', 'nama'];

    /** Kolom pada tabel aset yang menyimpan nama kategori, per jenis aset. */
    public const KOLOM = [
        'lpju' => 'jenis_lpju',
        'rambu' => 'jenis_rambu',
        'apil' => 'jenis_apil',
    ];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id')->orderBy('id');
    }

    /**
     * Nama yang tersimpan di aset: nama induk diikuti nama sub-kategori, misalnya "Panel surya 3 in 1".
     */
    public function namaLengkap(): string
    {
        return $this->induk ? "{$this->induk->nama} {$this->nama}" : $this->nama;
    }

    /**
     * Pilihan kategori satu jenis aset untuk form: kategori utama beserta sub-kategorinya, urut sesuai urutan dibuat.
     *
     * @return list<array{nama: string, anak: list<string>}>
     */
    public static function strukturUntuk(string $jenis): array
    {
        return static::where('jenis', $jenis)->whereNull('induk_id')->with('anak')->orderBy('id')->get()
            ->map(fn (self $kategori): array => ['nama' => $kategori->nama, 'anak' => $kategori->anak->pluck('nama')->all()])
            ->all();
    }

    /**
     * Nama lengkap yang boleh disimpan di aset: kategori tanpa sub-kategori, atau setiap sub-kategorinya.
     *
     * @return list<string>
     */
    public static function namaUntuk(string $jenis): array
    {
        $nama = [];
        foreach (static::strukturUntuk($jenis) as $kategori) {
            if ($kategori['anak'] === []) {
                $nama[] = $kategori['nama'];
            }
            foreach ($kategori['anak'] as $anak) {
                $nama[] = "{$kategori['nama']} {$anak}";
            }
        }

        return $nama;
    }

    /**
     * Nama lengkap yang mungkin dipakai aset untuk kategori ini: dirinya sendiri dan semua sub-kategorinya.
     *
     * @return list<string>
     */
    public function namaDipakai(): array
    {
        return [$this->namaLengkap(), ...$this->anak->map(fn (self $anak): string => "{$this->nama} {$anak->nama}")->all()];
    }

    /**
     * Jumlah aset yang memakai kategori ini (termasuk sub-kategorinya); yang masih dipakai tidak boleh dihapus atau dipindah jenis.
     */
    public function assetCount(): int
    {
        return config('aset.jenis')[$this->jenis]::whereIn(self::KOLOM[$this->jenis], $this->namaDipakai())->count();
    }
}
