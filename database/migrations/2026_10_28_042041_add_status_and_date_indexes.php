<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk kolom yang selalu difilter atau diurutkan oleh peta, dashboard, dan daftar aduan.
     */
    public function up(): void
    {
        foreach (['lpju', 'rambu'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index('status');
            });
        }

        Schema::table('aduan', function (Blueprint $table) {
            $table->index(['status_aduan', 'tanggal_aduan']);
            $table->index('tanggal_aduan');
        });

        Schema::table('histori', function (Blueprint $table) {
            $table->index('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['lpju', 'rambu'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['status']);
            });
        }

        Schema::table('aduan', function (Blueprint $table) {
            $table->dropIndex(['status_aduan', 'tanggal_aduan']);
            $table->dropIndex(['tanggal_aduan']);
        });

        Schema::table('histori', function (Blueprint $table) {
            $table->dropIndex(['tanggal']);
        });
    }
};
