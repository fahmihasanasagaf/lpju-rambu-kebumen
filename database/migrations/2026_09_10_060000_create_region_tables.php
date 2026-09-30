<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel wilayah dipakai oleh skema lama yang dibuat di luar migrasi Laravel.
     * Guarded: database yang sudah punya tabel dilewati tanpa menyentuh isinya.
     * Tipe id harus integer (bukan bigint) karena lpju.desa_id dan rambu.desa_id
     * dideklarasikan $table->integer('desa_id') dan menyambung ke desa.id.
     */
    public function up(): void
    {
        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->string('kode', 2)->unique('uq_kecamatan_kode');
                $table->string('kecamatan')->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table) {
                $table->integer('id')->primary();
                $table->string('kd_kec', 2)->nullable();
                $table->string('kd_desa', 4)->nullable();
                $table->string('desa', 64)->nullable();
                $table->string('kec_dtks', 32)->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();

                $table->index('kd_kec', 'idx_desa_kd_kec');
                $table->foreign('kd_kec', 'fk_desa_kecamatan')
                    ->references('kode')->on('kecamatan')
                    ->onUpdate('cascade')->onDelete('restrict');
            });
        }
    }

    /**
     * Reverse the migrations. Tabel yang sudah ada sebelum migrasi ini (sebuah
     * instalasi lama) tidak dibuat oleh migrasi ini, jadi tidak boleh di-drop.
     */
    public function down(): void
    {
        // Intentionally left empty: see up() guard note above.
    }
};
