<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kewenangan aset (kementerian, provinsi, kabupaten, desa; lihat config/aset.php). Boleh kosong karena data lama belum mencatatnya.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lpju', 'rambu', 'apil', 'aset_lain'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('kewenangan', 20)->nullable()->after('sumber_dana_id');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('kewenangan');
            });
        }
    }
};
