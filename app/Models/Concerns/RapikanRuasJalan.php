<?php

namespace App\Models\Concerns;

use App\Services\NamaJalanService;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Ruas jalan selalu disimpan rapi ("jl. pemuda" menjadi "Jalan Pemuda") agar pencarian dan pengelompokan per jalan konsisten.
 */
trait RapikanRuasJalan
{
    protected function ruasJalan(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => NamaJalanService::rapikan($value));
    }
}
