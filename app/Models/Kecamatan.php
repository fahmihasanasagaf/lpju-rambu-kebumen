<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Tabel wilayah dibuat di luar migrasi Laravel dan tidak punya kolom
// created_at/updated_at, sehingga Eloquent tidak boleh menulis keduanya.
#[WithoutTimestamps]
class Kecamatan extends Model
{
    use HasFactory;

    protected $table = 'kecamatan';

    protected $primaryKey = 'id';

    protected $fillable = ['kode', 'kecamatan', 'latitude', 'longitude'];

    public function desa(): HasMany
    {
        return $this->hasMany(Desa::class, 'kd_kec', 'kode');
    }
}
