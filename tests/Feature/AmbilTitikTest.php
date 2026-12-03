<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Ambil titik": petugas memilih desa, lalu menyimpan lokasi GPS HP-nya ke aset yang belum punya koordinat.
 */
class AmbilTitikTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_lists_assets_without_a_point_per_desa_and_saves_a_location(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Ayah']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Tlogosari']);
        $tanpaTitik = Lpju::create(['desa_id' => $desa->id, 'alamat' => 'Jalan Poros Desa', 'jenis_lpju' => 'LED', 'qr_code' => 'LPJU-0001', 'petugas_id' => $operator->id]);
        Lpju::create(['desa_id' => $desa->id, 'alamat' => 'Jl. Sudah Ada', 'qr_code' => 'LPJU-0002', 'petugas_id' => $operator->id, 'latitude' => '-7.7', 'longitude' => '109.4']);

        $this->actingAs($operator, 'web')->get('/assets/ambil-titik')->assertOk()->assertSee('Tlogosari, Ayah (1)')->assertDontSee('Jalan Poros Desa');
        $this->get("/assets/ambil-titik?jenis=lpju&desa_id={$desa->id}")->assertOk()->assertSee('Jalan Poros Desa')->assertDontSee('Jl. Sudah Ada');

        $this->patchJson("/assets/ambil-titik/lpju/{$tanpaTitik->id}", ['latitude' => -7.7012345, 'longitude' => 109.4123456])
            ->assertOk()->assertJsonPath('message', 'Titik LPJU-0001 tersimpan.');
        $this->assertDatabaseHas('lpju', ['id' => $tanpaTitik->id, 'latitude' => '-7.7012345', 'longitude' => '109.4123456', 'alamat' => 'Jalan Poros Desa']);

        $this->patchJson("/assets/ambil-titik/lpju/{$tanpaTitik->id}", ['latitude' => -95])->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude']);
        $this->patchJson("/assets/ambil-titik/tiang/{$tanpaTitik->id}", ['latitude' => -7.7, 'longitude' => 109.4])->assertNotFound();
    }

    public function test_guest_cannot_save_a_location(): void
    {
        $this->get('/assets/ambil-titik')->assertRedirect('/login');
        $this->patchJson('/assets/ambil-titik/lpju/1', ['latitude' => -7.7, 'longitude' => 109.4])->assertUnauthorized();
    }
}
