<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\KategoriAset;
use App\Models\Kecamatan;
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
}
