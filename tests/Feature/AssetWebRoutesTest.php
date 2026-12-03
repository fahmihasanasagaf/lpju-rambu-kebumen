<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman aset memakai rute dan controller Web sendiri (login sesi); /api tinggal untuk pemakai API.
 */
class AssetWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_pages_call_web_routes_not_the_api(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach (['lpju', 'rambu', 'apil'] as $jenis) {
            foreach (["/assets/{$jenis}", "/assets/{$jenis}/create"] as $page) {
                $this->actingAs($operator, 'web')->get($page)->assertOk()->assertDontSee('/api/', false);
            }
        }
    }

    public function test_page_data_requires_a_session_and_deleting_is_for_admins(): void
    {
        $this->getJson('/assets/rambu/data')->assertUnauthorized();
        $this->getJson('/referensi/desa')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $admin = User::factory()->create(['role' => 'admin']);
        [$desa, $sumber] = $this->references();
        $this->actingAs($operator, 'web');

        $this->getJson('/referensi/desa')->assertOk()->assertJsonPath('0.kecamatan.kecamatan', 'Kebumen');
        // Form tambah aset sudah membawa daftar desa agar pilihan desa tampil tanpa menunggu permintaan terpisah.
        $this->get('/assets/lpju/create')->assertOk()->assertSee('<script id="referensi-desa" type="application/json">', false)->assertSee('Panjer');
        $this->getJson('/referensi/sumber-dana')->assertOk()->assertJsonPath('0.nama_sumber', 'APBD');

        $this->postJson('/assets/rambu', ['desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda'])
            ->assertUnprocessable()->assertJsonValidationErrors(['jenis_rambu']);
        $id = $this->postJson('/assets/rambu', [
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Jl. Pemuda', 'jenis_rambu' => 'Rambu peringatan',
        ])->assertCreated()->assertJsonPath('message', 'Rambu RAMBU-0001 berhasil ditambahkan.')->json('id');

        $this->getJson('/assets/rambu/data?search=Pemuda')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/assets/rambu/data?titik=kosong')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/assets/rambu/data?titik=ada')->assertOk()->assertJsonPath('total', 0);
        $this->getJson('/assets/rambu/data?distinct=tahun_anggaran')->assertOk()->assertJsonPath('data', []);

        // Form edit mengirim POST dengan _method=PUT agar foto ikut terbaca.
        $this->post("/assets/rambu/{$id}", ['_method' => 'PUT', 'status' => 'rusak', 'keterangan_histori' => 'Tertabrak'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('message', 'Rambu RAMBU-0001 berhasil diperbarui.');
        $this->getJson("/assets/rambu/{$id}/data")->assertOk()
            ->assertJsonPath('status', 'rusak')
            ->assertJsonPath('histori.0.keterangan', 'Tertabrak');

        $this->deleteJson("/assets/rambu/{$id}")->assertForbidden();
        $this->actingAs($admin, 'web')->deleteJson("/assets/rambu/{$id}")->assertOk()->assertJsonPath('message', 'Rambu RAMBU-0001 berhasil dihapus.');
        $this->assertDatabaseCount('rambu', 0);
    }

    /** @return array{Desa, SumberDana} */
    private function references(): array
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);

        return [
            Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']),
            SumberDana::create(['nama_sumber' => 'APBD']),
        ];
    }
}
