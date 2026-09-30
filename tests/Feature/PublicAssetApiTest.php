<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicAssetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_lpju_payload_is_whitelisted(): void
    {
        $asset = $this->lpju();

        $response = $this->getJson('/api/lpju')->assertOk();
        $payload = $response->json('data');

        $this->assertNotEmpty($payload);
        $this->assertArrayHasKey('data', $response->json());
        $this->assertArrayHasKey('id', $payload[0]);
        $this->assertArrayHasKey('latitude', $payload[0]);
        $this->assertArrayHasKey('desa', $payload[0]);
        $this->assertArrayNotHasKey('petugas', $payload[0]);
        $this->assertArrayNotHasKey('petugas_id', $payload[0]);
        $this->assertArrayNotHasKey('email', $payload[0]);
        $this->assertArrayNotHasKey('role', $payload[0]);
        $this->assertArrayNotHasKey('password', $payload[0]);
        $this->assertSame($asset->id, $payload[0]['id']);
    }

    public function test_public_rambu_payload_is_whitelisted(): void
    {
        $this->rambu();

        $response = $this->getJson('/api/rambu')->assertOk();
        $payload = $response->json('data');

        $this->assertNotEmpty($payload);
        $this->assertArrayHasKey('data', $response->json());
        $this->assertArrayHasKey('jenis_rambu', $payload[0]);
        $this->assertArrayNotHasKey('petugas', $payload[0]);
        $this->assertArrayNotHasKey('petugas_id', $payload[0]);
        $this->assertArrayNotHasKey('email', $payload[0]);
        $this->assertArrayNotHasKey('role', $payload[0]);
        $this->assertArrayNotHasKey('password', $payload[0]);
    }

    public function test_asset_detail_requires_auth_and_internal_payload_is_safe(): void
    {
        $asset = $this->lpju();

        $this->getJson('/api/lpju/'.$asset->id)->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $response = $this->actingAs($operator, 'sanctum')
            ->getJson('/api/lpju/'.$asset->id)
            ->assertOk();

        $response->assertJsonPath('petugas.name', $asset->petugas->name);
        $response->assertJsonMissingPath('petugas.email');
        $response->assertJsonMissingPath('petugas.role');
        $response->assertJsonMissingPath('petugas.password');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table): void {
                $table->integer('id')->primary();
                $table->string('kode', 2)->unique('uq_kecamatan_kode');
                $table->string('kecamatan')->nullable();
                $table->string('latitude')->nullable();
                $table->string('longitude')->nullable();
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

        Kecamatan::firstOrCreate(['kode' => '01'], ['kecamatan' => 'Kebumen']);
        Desa::firstOrCreate(
            ['kd_kec' => '01', 'kd_desa' => '001'],
            ['desa' => 'Kebumen', 'kec_dtks' => 'Kebumen']
        );
        SumberDana::firstOrCreate(['nama_sumber' => 'APBD']);
    }

    private function lpju(): Lpju
    {
        return Lpju::create([
            'desa_id' => Desa::first()->id,
            'sumber_dana_id' => SumberDana::first()->id,
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.678600',
            'longitude' => '109.656500',
            'status' => 'baik',
            'qr_code' => 'LPJU-0001',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }

    private function rambu(): Rambu
    {
        return Rambu::create([
            'desa_id' => Desa::first()->id,
            'sumber_dana_id' => SumberDana::first()->id,
            'jenis_rambu' => 'Peringatan',
            'alamat' => 'Jalan Kebumen',
            'latitude' => '-7.678600',
            'longitude' => '109.656500',
            'status' => 'baik',
            'qr_code' => 'RAMBU-0001',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
