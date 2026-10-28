<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegionReferenceDataTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_duplicate_kecamatan_code_is_a_validation_error(): void
    {
        $existing = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $other = Kecamatan::create(['kode' => '02', 'kecamatan' => 'Ayah']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/kecamatan', ['kode' => '01', 'kecamatan' => 'Ganda'])
            ->assertUnprocessable()->assertJsonValidationErrors(['kode']);
        $this->actingAs($admin, 'sanctum')->putJson('/api/kecamatan/'.$other->id, ['kode' => '01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['kode']);
        $this->actingAs($admin, 'sanctum')->putJson('/api/kecamatan/'.$existing->id, ['kode' => '01', 'kecamatan' => 'Kebumen Kota'])
            ->assertOk();
    }

    public function test_reference_data_in_use_cannot_be_deleted_and_explains_why(): void
    {
        $kecamatan = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Karangsari']);
        $sumberDana = SumberDana::create(['nama_sumber' => 'APBD']);
        $asset = Lpju::create(['desa_id' => $desa->id, 'sumber_dana_id' => $sumberDana->id, 'alamat' => 'Jalan', 'status' => 'baik', 'petugas_id' => User::factory()->create()->id]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/kecamatan/'.$kecamatan->id)
            ->assertStatus(422)->assertJsonPath('message', 'Kecamatan Kebumen masih memiliki 1 desa, sehingga tidak dapat dihapus.');
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/desa/'.$desa->id)
            ->assertStatus(422)->assertJsonPath('message', 'Desa Karangsari masih memiliki 1 aset, sehingga tidak dapat dihapus.');
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/sumber-dana/'.$sumberDana->id)
            ->assertStatus(422)->assertJsonPath('message', 'Sumber dana APBD masih dipakai 1 aset, sehingga tidak dapat dihapus.');

        $asset->delete();

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/sumber-dana/'.$sumberDana->id)->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/desa/'.$desa->id)->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/kecamatan/'.$kecamatan->id)->assertOk();
    }
}
