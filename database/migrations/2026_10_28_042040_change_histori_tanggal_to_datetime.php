<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Histori menyimpan jam perubahan agar urutan perubahan di hari yang sama tetap benar.
     * Baris lama diisi jam dari created_at bila tanggalnya sama.
     */
    public function up(): void
    {
        Schema::table('histori', function (Blueprint $table) {
            $table->dateTime('tanggal')->change();
        });

        DB::table('histori')
            ->whereNotNull('created_at')
            ->whereRaw('DATE(created_at) = DATE(tanggal)')
            ->update(['tanggal' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('histori', function (Blueprint $table) {
            $table->date('tanggal')->change();
        });
    }
};
