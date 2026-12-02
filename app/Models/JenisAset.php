<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis aset tambahan (misalnya marka jalan) yang dikelola admin di Master data; asetnya di tabel aset_lain.
 */
class JenisAset extends Model
{
    protected $table = 'jenis_aset';

    protected $fillable = ['nama'];

    public function aset(): HasMany
    {
        return $this->hasMany(AsetLain::class);
    }
}
