<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis aset tambahan di luar LPJU, rambu, dan APIL (misalnya marka jalan) yang ditambah admin dari Master data.
 * Asetnya tersimpan bersama di tabel aset_lain: hanya data dan titik di peta, tanpa kode QR dan tanpa aduan warga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_aset', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->timestamps();
        });

        Schema::create('aset_lain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_aset_id')->constrained('jenis_aset')->restrictOnDelete();
            // desa.id bertipe integer (lihat migrasi wilayah), jadi tidak memakai foreignId.
            $table->integer('desa_id');
            $table->foreign('desa_id')->references('id')->on('desa')->restrictOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_dana')->restrictOnDelete();
            $table->string('alamat');
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->integer('tahun_anggaran')->nullable();
            $table->date('tanggal_diterima')->nullable();
            $table->date('tanggal_pasang')->nullable();
            $table->string('status')->default('baik')->index();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset_lain');
        Schema::dropIfExists('jenis_aset');
    }
};
