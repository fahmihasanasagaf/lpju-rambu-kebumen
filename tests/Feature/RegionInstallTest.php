<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RegionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegionInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_schema_has_region_tables_without_timestamps(): void
    {
        $this->assertTrue(Schema::hasTable('kecamatan'));
        $this->assertTrue(Schema::hasTable('desa'));
        $this->assertFalse(Schema::hasColumn('kecamatan', 'created_at'));
        $this->assertFalse(Schema::hasColumn('kecamatan', 'updated_at'));
        $this->assertFalse(Schema::hasColumn('desa', 'created_at'));
        $this->assertFalse(Schema::hasColumn('desa', 'updated_at'));

        $this->assertSame('integer', Schema::getColumnType('kecamatan', 'id'));
        $this->assertSame('integer', Schema::getColumnType('desa', 'id'));
        $this->assertSame('integer', Schema::getColumnType('lpju', 'desa_id'));
        $this->assertSame('integer', Schema::getColumnType('rambu', 'desa_id'));
    }

    public function test_region_migration_skips_existing_tables_and_preserves_rows(): void
    {
        DB::table('kecamatan')->insert([
            'id' => 91001,
            'kode' => '98',
            'kecamatan' => 'Jangan Diubah',
        ]);
        DB::table('desa')->insert([
            'id' => 91001,
            'kd_kec' => '98',
            'kd_desa' => '9999',
            'desa' => 'Jangan Diubah',
        ]);

        $migration = require database_path('migrations/2026_09_10_060000_create_region_tables.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $migration->up();

        $this->assertDatabaseHas('kecamatan', [
            'id' => 91001,
            'kode' => '98',
            'kecamatan' => 'Jangan Diubah',
        ]);
        $this->assertDatabaseHas('desa', [
            'id' => 91001,
            'kd_kec' => '98',
            'kd_desa' => '9999',
            'desa' => 'Jangan Diubah',
        ]);
    }

    public function test_region_seeder_is_idempotent_without_a_unique_key(): void
    {
        $desaIndexes = Schema::getIndexes('desa');
        $composite = array_filter(
            $desaIndexes,
            fn (array $index): bool => $index['unique'] && $index['columns'] === ['kd_kec', 'kd_desa'],
        );
        $this->assertSame([], array_values($composite), 'Produksi tidak punya unique (kd_kec, kd_desa): seeder tidak boleh mengandalkannya.');

        $seeder = app(RegionSeeder::class);
        $seeder->run();
        $firstCounts = [
            'kecamatan' => DB::table('kecamatan')->count(),
            'desa' => DB::table('desa')->count(),
        ];

        $seeder->run();

        $this->assertSame($firstCounts['kecamatan'], DB::table('kecamatan')->count());
        $this->assertSame($firstCounts['desa'], DB::table('desa')->count());
        $this->assertSame(26, $firstCounts['kecamatan']);
        $this->assertSame(460, $firstCounts['desa']);
    }

    public function test_region_seeder_preserves_locally_edited_rows(): void
    {
        app(RegionSeeder::class)->run();

        DB::table('desa')->where(['kd_kec' => '01', 'kd_desa' => '2001'])
            ->update(['desa' => 'Desa Editan Lokal']);
        DB::table('kecamatan')->where('kode', '01')
            ->update(['kecamatan' => 'Kecamatan Editan Lokal']);

        app(RegionSeeder::class)->run();

        $this->assertDatabaseHas('desa', ['kd_kec' => '01', 'kd_desa' => '2001', 'desa' => 'Desa Editan Lokal']);
        $this->assertDatabaseHas('kecamatan', ['kode' => '01', 'kecamatan' => 'Kecamatan Editan Lokal']);
        $this->assertSame(26, DB::table('kecamatan')->count());
        $this->assertSame(460, DB::table('desa')->count());
    }

    public function test_database_seeder_does_not_touch_region_data(): void
    {
        (new RegionSeeder)->run();
        $before = [
            'kecamatan' => DB::table('kecamatan')->count(),
            'desa' => DB::table('desa')->count(),
        ];

        app(DatabaseSeeder::class)->run();

        $this->assertSame($before['kecamatan'], DB::table('kecamatan')->count());
        $this->assertSame($before['desa'], DB::table('desa')->count());
        $this->assertNotContains(
            'RegionSeeder',
            $this->callsInDatabaseSeeder(),
            'DatabaseSeeder tidak boleh memanggil RegionSeeder.',
        );
    }

    /**
     * @return list<string>
     */
    private function callsInDatabaseSeeder(): array
    {
        preg_match_all('/\$this->call\(([^)]+)\)/', file_get_contents(database_path('seeders/DatabaseSeeder.php')), $matches);

        return array_map('trim', $matches[1]);
    }
}
