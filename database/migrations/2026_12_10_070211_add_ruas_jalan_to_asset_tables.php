<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nama ruas jalan tempat aset berdiri, terisi otomatis dari titik di peta. Alamat tetap untuk patokan lokasi (depan SD, pertigaan, dan sebagainya).
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lpju', 'rambu', 'apil', 'aset_lain'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('ruas_jalan')->nullable()->after('alamat');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('ruas_jalan');
            });
        }
    }
};
