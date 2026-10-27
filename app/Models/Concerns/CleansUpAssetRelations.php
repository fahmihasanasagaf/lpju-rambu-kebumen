<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Membersihkan data turunan saat aset (LPJU/Rambu) dihapus.
 *
 * Relasi aduan dan histori bersifat polymorphic sehingga tidak bisa
 * memakai foreign key cascade. Baris aduan dan histori dihapus bersama
 * aset, sedangkan file foto baru dihapus setelah transaksi commit agar
 * tidak hilang bila penghapusan dibatalkan.
 */
trait CleansUpAssetRelations
{
    public static function bootCleansUpAssetRelations(): void
    {
        static::deleting(function (Model $asset): void {
            $aduan = $asset->aduan()->get();
            $fotoPaths = $aduan->pluck('foto')->push($asset->foto)->filter()->values()->all();

            $aduan->each->delete();
            $asset->histori()->delete();

            DB::afterCommit(fn () => Storage::disk('public')->delete($fotoPaths));
        });
    }
}
