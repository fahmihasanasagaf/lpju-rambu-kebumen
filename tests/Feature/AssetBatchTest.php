<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Tambah per ruas jalan": beberapa aset di satu ruas jalan disimpan sekaligus, semua atau tidak sama sekali.
 */
class AssetBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_records_several_lpju_on_one_road_with_their_own_codes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$desa, $sumber] = $this->references();
        Lpju::create(['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Lama', 'petugas_id' => $operator->id, 'qr_code' => 'LPJU-0001']);

        $this->actingAs($operator, 'web')->get('/assets/lpju/create-ruas')->assertOk()->assertSee('Tambah LPJU per ruas jalan')->assertDontSee('/api/', false);

        $this->postJson('/assets/lpju/batch', [
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda', 'tahun_anggaran' => 2026, 'jenis_lpju' => 'Panel surya 2 in 1',
            'titik' => [['latitude' => -7.6701, 'longitude' => 109.6501], ['latitude' => -7.6702, 'longitude' => 109.6502], ['latitude' => -7.6703, 'longitude' => 109.6503]],
        ])->assertCreated()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('codes', ['LPJU-0002', 'LPJU-0003', 'LPJU-0004'])
            ->assertJsonPath('message', '3 LPJU berhasil ditambahkan (LPJU-0002 s.d. LPJU-0004).');

        $this->assertSame(3, Lpju::where('alamat', 'Jl. Pemuda')->where('jenis_lpju', 'Panel surya 2 in 1')->where('tahun_anggaran', 2026)->where('status', 'baik')->where('petugas_id', $operator->id)->count());
        $this->assertDatabaseHas('lpju', ['qr_code' => 'LPJU-0003', 'latitude' => '-7.6702', 'longitude' => '109.6502']);
    }

    public function test_invalid_point_or_missing_shared_field_saves_nothing(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$desa, $sumber] = $this->references();
        $this->actingAs($operator, 'web');

        $this->postJson('/assets/lpju/batch', ['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda', 'titik' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['titik']);
        $this->postJson('/assets/lpju/batch', [
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda',
            'titik' => [['latitude' => -7.67, 'longitude' => 109.65], ['latitude' => -95, 'longitude' => 109.65]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['titik.1.latitude']);
        // Rambu tetap wajib jenis rambu, seperti tambah satu per satu.
        $this->postJson('/assets/rambu/batch', ['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda', 'titik' => [['latitude' => -7.67, 'longitude' => 109.65]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['jenis_rambu']);

        $this->assertDatabaseCount('lpju', 0);
        $this->assertDatabaseCount('rambu', 0);
    }

    public function test_api_batch_requires_a_token_and_returns_each_asset(): void
    {
        [$desa, $sumber] = $this->references();
        $payload = [
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pahlawan', 'jenis_rambu' => 'Rambu larangan',
            'titik' => [['latitude' => -7.67, 'longitude' => 109.65], ['latitude' => -7.68, 'longitude' => 109.66]],
        ];

        $this->postJson('/api/rambu/batch', $payload)->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'sanctum')->postJson('/api/rambu/batch', $payload)
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.qr_code', 'RAMBU-0002')
            ->assertJsonPath('data.1.jenis_rambu', 'Rambu larangan');
        $this->assertSame(2, Rambu::where('alamat', 'Jl. Pahlawan')->count());
    }

    /**
     * @return array{0: Desa, 1: SumberDana}
     */
    private function references(): array
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);

        return [
            Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']),
            SumberDana::create(['nama_sumber' => 'APBD']),
        ];
    }
}
