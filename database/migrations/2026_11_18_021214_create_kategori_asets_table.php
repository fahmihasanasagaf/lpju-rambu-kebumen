<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master data kategori aset: pilihan jenis LPJU, jenis rambu, dan jenis APIL yang bisa ditambah admin.
     * Sebelumnya daftar ini tertulis di config/rambu-jenis.php dan config/aset.php; isinya dipindah ke sini.
     */
    public function up(): void
    {
        Schema::create('kategori_aset', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('nama', 100);
            $table->timestamps();

            $table->unique(['jenis', 'nama']);
        });

        Schema::table('lpju', function (Blueprint $table) {
            // Nullable: LPJU lama belum punya jenis; wajib diisi setelah admin membuat kategori LPJU.
            $table->string('jenis_lpju')->nullable()->after('sumber_dana_id');
        });

        $now = now();
        $awal = [
            'rambu' => ['Rambu peringatan', 'Rambu larangan', 'Rambu perintah', 'Rambu petunjuk', 'Papan tambahan'],
            'apil' => ['Lampu tiga warna', 'Lampu dua warna', 'Lampu satu warna (warning light)'],
        ];
        foreach ($awal as $jenis => $daftar) {
            DB::table('kategori_aset')->insert(array_map(fn (string $nama): array => ['jenis' => $jenis, 'nama' => $nama, 'created_at' => $now, 'updated_at' => $now], $daftar));
        }
    }

    public function down(): void
    {
        Schema::table('lpju', function (Blueprint $table) {
            $table->dropColumn('jenis_lpju');
        });
        Schema::dropIfExists('kategori_aset');
    }
};
