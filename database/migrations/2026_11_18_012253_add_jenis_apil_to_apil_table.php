<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('apil', function (Blueprint $table) {
            // Nullable: APIL yang sudah tercatat belum punya jenis dan dilengkapi lewat form edit.
            $table->string('jenis_apil')->nullable()->after('sumber_dana_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('apil', function (Blueprint $table) {
            $table->dropColumn('jenis_apil');
        });
    }
};
