<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sub-kategori (satu tingkat): misalnya LPJU "Panel surya" berisi "2 in 1" dan "3 in 1".
     * Lalu jenis LPJU dari Dishub: Biasa, dan Panel surya dengan tipe 2 in 1 atau 3 in 1.
     */
    public function up(): void
    {
        Schema::table('kategori_aset', function (Blueprint $table) {
            $table->foreignId('induk_id')->nullable()->after('jenis')->constrained('kategori_aset')->restrictOnDelete();
        });

        $now = now();
        $baris = fn (string $nama, ?int $induk = null): array => ['jenis' => 'lpju', 'nama' => $nama, 'induk_id' => $induk, 'created_at' => $now, 'updated_at' => $now];
        DB::table('kategori_aset')->insertOrIgnore($baris('Biasa'));
        DB::table('kategori_aset')->insertOrIgnore($baris('Panel surya'));
        $panelSurya = DB::table('kategori_aset')->where('jenis', 'lpju')->where('nama', 'Panel surya')->value('id');
        DB::table('kategori_aset')->insertOrIgnore([$baris('2 in 1', $panelSurya), $baris('3 in 1', $panelSurya)]);
    }

    public function down(): void
    {
        DB::table('kategori_aset')->where('jenis', 'lpju')->whereNotNull('induk_id')->whereIn('nama', ['2 in 1', '3 in 1'])->delete();
        DB::table('kategori_aset')->where('jenis', 'lpju')->whereNull('induk_id')->whereIn('nama', ['Biasa', 'Panel surya'])->delete();
        Schema::table('kategori_aset', function (Blueprint $table) {
            $table->dropConstrainedForeignId('induk_id');
        });
    }
};
