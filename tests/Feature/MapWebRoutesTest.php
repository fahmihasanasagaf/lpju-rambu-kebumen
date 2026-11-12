<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Peta di landing, form aduan, dan panel internal memakai rute Web (/peta/...), bukan /api.
 */
class MapWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_map_data_only_exposes_marker_fields(): void
    {
        $lpju = $this->lpju();

        $this->getJson('/peta/data')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('total_lpju', 1)
            ->assertJsonPath('data.0.jenis', 'lpju')
            ->assertJsonPath('data.0.desa.kecamatan', 'Kebumen')
            ->assertJsonMissingPath('data.0.petugas_id')
            ->assertJsonMissingPath('data.0.sumber_dana_id');

        $this->getJson("/peta/aset/lpju/{$lpju->id}")->assertOk()
            ->assertJsonPath('qr_code', 'LPJU-0001')
            ->assertJsonMissingPath('petugas_id');
        $this->getJson("/peta/aset/tiang/{$lpju->id}")->assertNotFound();
        $this->getJson('/peta/aset/lpju/999999')->assertNotFound();
    }

    public function test_map_pages_use_web_routes_and_district_list_needs_a_session(): void
    {
        $this->getJson('/referensi/kecamatan')->assertUnauthorized();
        $this->get('/')->assertOk()->assertDontSee('/api/', false);

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->getJson('/referensi/kecamatan')->assertOk();
        $this->get('/assets/map')->assertOk()->assertDontSee('/api/', false);
    }

    private function lpju(): Lpju
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);

        return Lpju::create([
            'desa_id' => Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer'])->id,
            'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id,
            'alamat' => 'Jalan Kebumen', 'latitude' => '-7.6786', 'longitude' => '109.6565',
            'status' => 'baik', 'qr_code' => 'LPJU-0001',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
