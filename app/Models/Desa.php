<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Tabel wilayah dibuat di luar migrasi Laravel dan tidak punya kolom
// created_at/updated_at, sehingga Eloquent tidak boleh menulis keduanya.
#[WithoutTimestamps]
class Desa extends Model
{
    use HasFactory;

    protected $table = 'desa';

    protected $primaryKey = 'id';

    protected $fillable = ['kd_kec', 'kd_desa', 'desa', 'kec_dtks', 'latitude', 'longitude'];

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kd_kec', 'kode');
    }

    public function lpju(): HasMany
    {
        return $this->hasMany(Lpju::class);
    }

    public function rambu(): HasMany
    {
        return $this->hasMany(Rambu::class);
    }

    public function apil(): HasMany
    {
        return $this->hasMany(Apil::class);
    }

    public function asetLain(): HasMany
    {
        return $this->hasMany(AsetLain::class);
    }

    /**
     * Jumlah LPJU, rambu, dan APIL di desa ini; desa yang masih punya aset tidak boleh dihapus.
     */
    public function assetCount(): int
    {
        return $this->lpju()->count() + $this->rambu()->count() + $this->apil()->count() + $this->asetLain()->count();
    }

    /**
     * Daftar desa beserta kecamatannya untuk pilihan di form. Ikut dikirim bersama halaman agar pilihan desa
     * langsung tersedia tanpa menunggu permintaan terpisah.
     *
     * @return Collection<int, Desa>
     */
    public static function referensi(): Collection
    {
        return static::with('kecamatan')->orderBy('desa')->get();
    }
}
