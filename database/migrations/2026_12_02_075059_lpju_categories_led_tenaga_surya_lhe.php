<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Jenis LPJU mengikuti data survei Dishub: LED, Tenaga Surya, dan LHE.
 * "Panel surya" berganti nama menjadi "Tenaga Surya" tanpa sub-kategori 2 in 1 / 3 in 1 (admin bisa menambahnya lagi).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $panelSurya = DB::table('kategori_aset')->where('jenis', 'lpju')->whereNull('induk_id')->where('nama', 'Panel surya')->value('id');
        if ($panelSurya !== null) {
            DB::table('kategori_aset')->where('induk_id', $panelSurya)->delete();
            DB::table('kategori_aset')->where('id', $panelSurya)->update(['nama' => 'Tenaga Surya', 'updated_at' => $now]);
        }
        DB::table('lpju')->where('jenis_lpju', 'like', 'Panel surya%')->update(['jenis_lpju' => 'Tenaga Surya']);

        foreach (['Tenaga Surya', 'LED', 'LHE'] as $nama) {
            if (! DB::table('kategori_aset')->where('jenis', 'lpju')->whereNull('induk_id')->where('nama', $nama)->exists()) {
                DB::table('kategori_aset')->insert(['jenis' => 'lpju', 'nama' => $nama, 'induk_id' => null, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('kategori_aset')->where('jenis', 'lpju')->whereNull('induk_id')->whereIn('nama', ['LED', 'LHE'])->delete();
        DB::table('kategori_aset')->where('jenis', 'lpju')->whereNull('induk_id')->where('nama', 'Tenaga Surya')->update(['nama' => 'Panel surya']);
        DB::table('lpju')->where('jenis_lpju', 'Tenaga Surya')->update(['jenis_lpju' => 'Panel surya']);
    }
};
