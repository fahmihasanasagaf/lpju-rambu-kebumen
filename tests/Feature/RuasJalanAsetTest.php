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
 * Ruas jalan tersimpan terpisah dari alamat di semua jenis aset, tampil di daftar, dan bisa dicari.
 */
class RuasJalanAsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_asset_type_saves_ruas_jalan_and_lists_it(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $marka = JenisAset::create(['nama' => 'Marka jalan']);

        $data = ['desa_id' => $desa->id, 'alamat' => 'Depan SD Adikarso 2', 'ruas_jalan' => 'Jalan Pupus', 'status' => 'baik'];
        $endpoints = ["/assets/lain/{$marka->id}" => $data];
        foreach (KategoriAset::KOLOM as $jenis => $kolom) {
            $endpoints["/assets/{$jenis}"] = [...$data, $kolom => KategoriAset::namaUntuk($jenis)[0] ?? 'Biasa'];
        }

        foreach ($endpoints as $url => $data) {
            $this->postJson($url, $data)->assertCreated();
            $this->getJson("{$url}/data?search=Pupus")->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.ruas_jalan', 'Jalan Pupus');
        }

        $this->getJson('/assets/data?search=Pupus')->assertOk()->assertJsonPath('total', count($endpoints))->assertJsonPath('data.0.ruas_jalan', 'Jalan Pupus');
    }

    public function test_emptied_optional_fields_are_cleared_when_editing(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);
        $id = $this->postJson('/assets/rambu', ['jenis_rambu' => KategoriAset::namaUntuk('rambu')[0] ?? 'Rambu peringatan', 'desa_id' => $desa->id, 'alamat' => 'Depan SD', 'ruas_jalan' => 'Jalan Pupus', 'kewenangan' => 'provinsi', 'tahun_anggaran' => 2025])
            ->assertCreated()->json('id');

        // Form edit mengirim kolom yang dikosongkan sebagai teks kosong.
        $this->put("/assets/rambu/{$id}", ['ruas_jalan' => '', 'kewenangan' => '', 'tahun_anggaran' => ''], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('rambu', ['id' => $id, 'alamat' => 'Depan SD', 'ruas_jalan' => null, 'kewenangan' => null, 'tahun_anggaran' => null]);
    }

    public function test_ruas_jalan_copied_from_alamat_is_cleared_but_typed_names_are_kept(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Mirit']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Mirit']);
        $simpan = fn (string $alamat, string $ruas): int => $this->postJson('/assets/rambu', ['jenis_rambu' => KategoriAset::namaUntuk('rambu')[0] ?? 'Rambu peringatan', 'desa_id' => $desa->id, 'alamat' => $alamat, 'ruas_jalan' => $ruas])->assertCreated()->json('id');

        $salinan = [$simpan('Jl. Pupus/Timur SD Adikarso 2', 'Jalan Pupus'), $simpan('DAENDELS', 'Jalan Daendels')];
        $diketik = $simpan('Jalan Pupus', 'Ruas Kebumen-Petanahan');

        (require database_path('migrations/2026_12_17_084500_clear_ruas_jalan_copied_from_alamat.php'))->up();

        foreach ($salinan as $id) {
            $this->assertDatabaseHas('rambu', ['id' => $id, 'ruas_jalan' => null]);
        }
        $this->assertDatabaseHas('rambu', ['id' => $salinan[0], 'alamat' => 'Jl. Pupus/Timur SD Adikarso 2']);
        $this->assertDatabaseHas('rambu', ['id' => $diketik, 'ruas_jalan' => 'Ruas Kebumen-Petanahan']);
    }
}
