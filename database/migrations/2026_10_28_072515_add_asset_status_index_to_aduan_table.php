<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peta dan halaman publik menghitung aduan terbuka/baru per aset (withCount).
     * Tanpa index ini MariaDB memilih index (status_aduan, tanggal_aduan) untuk
     * subquery "baru" dan memindai ratusan baris per aset: peta 5.000 aset butuh 4,7 detik.
     */
    public function up(): void
    {
        Schema::table('aduan', function (Blueprint $table) {
            $table->index(['aset_type', 'aset_id', 'status_aduan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aduan', function (Blueprint $table) {
            $table->dropIndex(['aset_type', 'aset_id', 'status_aduan']);
        });
    }
};
