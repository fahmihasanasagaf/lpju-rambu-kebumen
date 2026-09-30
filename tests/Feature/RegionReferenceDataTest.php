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

    public function test_admin_update_kecamatan_returns_updated_data_and_persists_without_timestamps(): void
    {
        $kecamatan = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')->putJson('/api/kecamatan/'.$kecamatan->id, [
            'kecamatan' => 'Buluspesantren',
            'latitude' => '-7.8000',
        ]);

        $response->assertOk();
        $response->assertJsonPath('kecamatan', 'Buluspesantren');
        $response->assertJsonPath('latitude', '-7.8000');
        $this->assertDatabaseHas('kecamatan', [
            'id' => $kecamatan->id,
            'kode' => '01',
            'kecamatan' => 'Buluspesantren',
            'latitude' => '-7.8000',
        ]);
        $this->assertFalse(Schema::hasColumn('kecamatan', 'created_at'));
    }

    public function test_admin_update_desa_returns_updated_data_and_persists_without_timestamps(): void
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Karangsari']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')->putJson('/api/desa/'.$desa->id, [
            'desa' => 'Sumberadi',
            'kec_dtks' => 'Kebumen',
        ]);

        $response->assertOk();
        $response->assertJsonPath('desa', 'Sumberadi');
        $response->assertJsonPath('kecamatan.kecamatan', 'Kebumen');
        $this->assertDatabaseHas('desa', [
            'id' => $desa->id,
            'kd_kec' => '01',
            'kd_desa' => '001',
            'desa' => 'Sumberadi',
            'kec_dtks' => 'Kebumen',
        ]);
        $this->assertFalse(Schema::hasColumn('desa', 'created_at'));
    }

    public function test_operator_cannot_update_kecamatan_or_desa(): void
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Karangsari']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator, 'sanctum')
            ->putJson('/api/kecamatan/1', ['kecamatan' => 'Diubah'])
            ->assertForbidden();
        $this->actingAs($operator, 'sanctum')
            ->putJson('/api/desa/'.$desa->id, ['desa' => 'Diubah'])
            ->assertForbidden();

        $this->assertDatabaseHas('kecamatan', ['kode' => '01', 'kecamatan' => 'Kebumen']);
        $this->assertDatabaseHas('desa', ['id' => $desa->id, 'desa' => 'Karangsari']);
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
