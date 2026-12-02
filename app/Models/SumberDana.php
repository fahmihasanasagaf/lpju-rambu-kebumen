<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SumberDana extends Model
{
    protected $table = 'sumber_dana';

    protected $fillable = ['nama_sumber'];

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
     * Jumlah LPJU, rambu, dan APIL yang memakai sumber dana ini; yang masih dipakai tidak boleh dihapus.
     */
    public function assetCount(): int
    {
        return $this->lpju()->count() + $this->rambu()->count() + $this->apil()->count() + $this->asetLain()->count();
    }
}
