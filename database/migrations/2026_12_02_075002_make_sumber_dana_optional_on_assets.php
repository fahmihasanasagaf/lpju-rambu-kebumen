<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber dana boleh kosong: data survei Dishub belum mencatat sumber dana, dan bisa dilengkapi lewat ubah aset.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['lpju', 'rambu', 'apil'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->unsignedBigInteger('sumber_dana_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['lpju', 'rambu', 'apil'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->unsignedBigInteger('sumber_dana_id')->nullable(false)->change();
            });
        }
    }
};
