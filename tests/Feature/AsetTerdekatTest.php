<?php

namespace Tests\Feature;

use App\Models\AsetLain;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Peringatan titik ganda: aset lain dalam 10 m dari titik yang dipilih di peta.
 */
class AsetTerdekatTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_other_assets_within_ten_meters_except_the_one_being_edited(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $data = ['desa_id' => $desa->id, 'status' => 'baik', 'petugas_id' => $operator->id];
        // 0,00005 derajat lintang kira-kira 5,6 m; 0,0002 kira-kira 22 m.
        $dekat = Lpju::create([...$data, 'qr_code' => 'LPJU-0001', 'alamat' => 'Depan SD', 'latitude' => '-7.67005', 'longitude' => '109.65']);
        Lpju::create([...$data, 'qr_code' => 'LPJU-0002', 'alamat' => 'Jauh', 'latitude' => '-7.6702', 'longitude' => '109.65']);
        Lpju::create([...$data, 'qr_code' => 'LPJU-0003', 'alamat' => 'Tanpa titik']);
        AsetLain::create([...$data, 'jenis_aset_id' => JenisAset::create(['nama' => 'Marka jalan'])->id, 'alamat' => 'Marka', 'latitude' => '-7.67', 'longitude' => '109.65']);

        $this->actingAs($operator, 'web')->getJson('/referensi/aset-terdekat?lat=-7.67&lng=109.65')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.jenis_label', 'Marka jalan')
            ->assertJsonPath('0.jarak', 0)
            ->assertJsonPath('1.kode', 'LPJU-0001')
            ->assertJsonPath('1.jarak', 6);

        $this->getJson("/referensi/aset-terdekat?lat=-7.67&lng=109.65&kecuali=lpju-{$dekat->id}")->assertOk()->assertJsonCount(1);
        $this->getJson('/referensi/aset-terdekat?lat=abc&lng=109.65')->assertUnprocessable();
    }
}
