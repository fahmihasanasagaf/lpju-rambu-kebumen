<?php

namespace Tests\Feature;

use App\Models\AsetLain;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kewenangan aset (Kementerian, Provinsi, Kabupaten, Desa) tersimpan dan bisa difilter di semua jenis aset.
 */
class KewenanganAsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_asset_type_saves_and_filters_by_kewenangan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $marka = JenisAset::create(['nama' => 'Marka jalan']);

        $data = ['desa_id' => $desa->id, 'alamat' => 'Jl. Pemuda', 'status' => 'baik'];
        $endpoints = ["/assets/lain/{$marka->id}" => $data];
        foreach (KategoriAset::KOLOM as $jenis => $kolom) {
            $endpoints["/assets/{$jenis}"] = [...$data, $kolom => KategoriAset::namaUntuk($jenis)[0] ?? 'Biasa'];
        }

        foreach ($endpoints as $url => $data) {
            $this->postJson($url, [...$data, 'kewenangan' => 'bupati'])->assertUnprocessable()->assertJsonValidationErrors(['kewenangan']);
            $this->postJson($url, [...$data, 'kewenangan' => 'provinsi'])->assertCreated();
            $this->postJson($url, $data)->assertCreated();

            $this->getJson("{$url}/data?kewenangan=provinsi")->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.kewenangan', 'provinsi');
            $this->getJson("{$url}/data")->assertOk()->assertJsonPath('total', 2);
            $this->get("{$url}/create")->assertOk()->assertSee('Kementerian');
        }

        $this->getJson("/assets/lain/{$marka->id}/data?titik=kosong")->assertOk()->assertJsonPath('total', 2);
        $this->getJson("/assets/lain/{$marka->id}/data?titik=ada")->assertOk()->assertJsonPath('total', 0);
    }

    public function test_admin_sets_kewenangan_for_every_filtered_asset_at_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $data = ['desa_id' => $desa->id, 'status' => 'baik', 'petugas_id' => $admin->id];
        $daendels = [Lpju::create([...$data, 'alamat' => 'Tiang 1', 'ruas_jalan' => 'Jalan Daendels']), Rambu::create([...$data, 'alamat' => 'Jl. Daendels km 3', 'jenis_rambu' => 'Rambu peringatan'])];
        AsetLain::create([...$data, 'jenis_aset_id' => JenisAset::create(['nama' => 'Marka jalan'])->id, 'alamat' => 'Jalan Daendels']);
        $lain = Lpju::create([...$data, 'alamat' => 'Jalan Pemuda', 'kewenangan' => 'desa']);

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')
            ->patchJson('/assets/kewenangan', ['search' => 'Daendels', 'kewenangan_baru' => 'provinsi'])->assertForbidden();

        $this->actingAs($admin, 'web')->patchJson('/assets/kewenangan', ['search' => 'Daendels', 'kewenangan_baru' => 'bupati'])
            ->assertUnprocessable()->assertJsonValidationErrors(['kewenangan_baru']);
        $this->patchJson('/assets/kewenangan', ['search' => 'Daendels', 'kewenangan_baru' => 'provinsi'])
            ->assertOk()->assertJsonPath('jumlah', 3)->assertJsonPath('message', 'Kewenangan 3 aset diubah menjadi Provinsi.');

        foreach ($daendels as $asset) {
            $this->assertSame('provinsi', $asset->fresh()->kewenangan);
        }
        $this->assertDatabaseHas('aset_lain', ['alamat' => 'Jalan Daendels', 'kewenangan' => 'provinsi']);
        $this->assertSame('desa', $lain->fresh()->kewenangan);
    }
}
