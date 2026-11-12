<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Operator yang bertanggung jawab atas perbaikan (yang datang memperbaiki), terpisah dari
     * pengguna yang menekan tombol: di aduan (saat ini), riwayat aduan, dan histori aset.
     */
    public function up(): void
    {
        foreach (['aduan', 'aduan_histories', 'histori'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('penanggung_jawab_id')->nullable()->constrained('users')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['aduan', 'aduan_histories', 'histori'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('penanggung_jawab_id');
            });
        }
    }
};
