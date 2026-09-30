<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegionReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skema ini meniru tabel wilayah yang dipakai aplikasi: dibuat di luar
     * migrasi Laravel dan tidak punya kolom created_at/updated_at.
     * Menambahkan $table->timestamps() di sini akan menyembunyikan cacat
     * yang sedang diuji, sehingga tidak boleh dilakukan.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kode', 2);
                $table->string('kecamatan')->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
                $table->unique('kode', 'uq_kecamatan_kode');
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table): void {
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

    public function test_admin_create_kecamatan_returns_201_and_persists_row_without_timestamp_columns(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/kecamatan', [
            'kode' => '01',
            'kecamatan' => 'Kebumen',
            'latitude' => '-7.6786',
            'longitude' => '109.6565',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('kode', '01');
        $response->assertJsonPath('kecamatan', 'Kebumen');

        $this->assertModelExists(Kecamatan::firstOrFail());
        $this->assertDatabaseHas('kecamatan', [
            'kode' => '01',
            'kecamatan' => 'Kebumen',
        ]);

        $this->assertFalse(
            Schema::hasColumn('kecamatan', 'created_at'),
            'Fixture tidak boleh memakai timestamps: tabel produksi tidak memilikinya.',
        );
    }

    public function test_admin_create_desa_returns_201_and_persists_row_without_timestamp_columns(): void
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/desa', [
            'kd_kec' => '01',
            'kd_desa' => '001',
            'desa' => 'Karangsari',
            'kec_dtks' => 'Kebumen',
            'latitude' => '-7.6786',
            'longitude' => '109.6565',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('desa', 'Karangsari');
        $response->assertJsonPath('kecamatan.kecamatan', 'Kebumen');

        $this->assertModelExists(Desa::firstOrFail());
        $this->assertDatabaseHas('desa', [
            'kd_kec' => '01',
            'kd_desa' => '001',
            'desa' => 'Karangsari',
        ]);

        $this->assertFalse(
            Schema::hasColumn('desa', 'created_at'),
            'Fixture tidak boleh memakai timestamps: tabel produksi tidak memilikinya.',
        );
    }
}
