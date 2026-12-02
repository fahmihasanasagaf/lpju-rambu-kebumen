<?php

namespace Tests\Feature;

use App\Models\AsetLain;
use App\Models\Desa;
use App\Models\JenisAset;
use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jenis aset tambahan dari Master data (misalnya marka jalan): data, peta petugas, dan laporan kondisi.
 */
class JenisAsetTambahanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_a_type_and_operator_records_its_assets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);

        $this->actingAs($admin, 'web')->postJson('/master-data/jenis-aset', ['nama' => '  Marka   jalan '])->assertCreated();
        $this->postJson('/master-data/jenis-aset', ['nama' => 'marka jalan'])->assertUnprocessable()->assertJsonValidationErrors(['nama']);
        $this->postJson('/master-data/jenis-aset', ['nama' => 'lpju'])->assertUnprocessable()->assertJsonValidationErrors(['nama']);
        $marka = JenisAset::where('nama', 'Marka jalan')->firstOrFail();
        $this->getJson('/master-data/data')->assertJsonFragment(['nama' => 'Marka jalan', 'jumlah_aset' => 0])
            ->assertJsonPath('jenis.0', ['id' => 'bawaan-lpju', 'nama' => 'LPJU', 'jumlah_aset' => 0, 'bawaan' => true]);

        $this->actingAs($operator, 'web')->get('/assets/lpju')->assertOk()->assertSee('Marka jalan');
        $this->get("/assets/lain/{$marka->id}")->assertOk()->assertSee('Data Marka jalan');
        $this->get("/assets/lain/{$marka->id}/create")->assertOk();
        $this->postJson("/assets/lain/{$marka->id}", ['desa_id' => $desa->id, 'alamat' => 'Jl. Pemuda', 'latitude' => -7.67, 'longitude' => 109.65, 'status' => 'rusak'])->assertCreated();
        $this->postJson("/assets/lain/{$marka->id}", ['desa_id' => $desa->id, 'alamat' => 'Jl. Kenanga', 'status' => 'baik'])->assertCreated();
        $this->postJson("/assets/lain/{$marka->id}", ['desa_id' => $desa->id, 'alamat' => 'Jl. X', 'latitude' => -7.67, 'status' => 'baik'])
            ->assertUnprocessable()->assertJsonValidationErrors(['longitude']);

        $aset = AsetLain::where('alamat', 'Jl. Pemuda')->firstOrFail();
        $this->getJson("/assets/lain/{$marka->id}/data?search=pemuda")->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.kode', "MARKA JALAN-000{$aset->id}");
        $this->get("/assets/lain/{$marka->id}/{$aset->id}/edit")->assertOk()->assertSee('Jl. Pemuda');
        $this->putJson("/assets/lain/{$marka->id}/{$aset->id}", ['desa_id' => $desa->id, 'alamat' => 'Jl. Pemuda 2', 'latitude' => -7.67, 'longitude' => 109.65, 'status' => 'rusak'])->assertOk();
        $this->deleteJson("/assets/lain/{$marka->id}/{$aset->id}")->assertForbidden();

        // Hanya peta petugas yang memuat jenis tambahan; peta publik tetap LPJU, rambu, dan APIL.
        $this->getJson('/peta/lain')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.jenis', "lain-{$marka->id}")->assertJsonPath('data.0.jenis_aset', 'Marka jalan');
        $this->getJson('/peta/data')->assertOk()->assertJsonCount(0, 'data');

        $this->getJson('/reports/data?jenis_laporan=kondisi')->assertOk()
            ->assertJsonPath("totals.lain-{$marka->id}", ['baik' => 1, 'rusak' => 1, 'perbaikan' => 0, 'total' => 2])
            ->assertJsonPath('totals.semua.total', 2);

        // Jenis dan desa yang masih punya aset tidak bisa dihapus; aset di jenis lain tidak bisa diakses lewat URL jenis ini.
        $this->actingAs($admin, 'web')->deleteJson("/master-data/jenis-aset/{$marka->id}")->assertUnprocessable();
        $this->deleteJson("/master-data/desa/{$desa->id}")->assertUnprocessable();
        $lain = JenisAset::create(['nama' => 'Cermin tikungan']);
        $this->deleteJson("/assets/lain/{$lain->id}/{$aset->id}")->assertNotFound();
        $this->deleteJson("/assets/lain/{$marka->id}/{$aset->id}")->assertOk();
    }

    public function test_guest_cannot_open_new_type_pages_or_markers(): void
    {
        $marka = JenisAset::create(['nama' => 'Marka jalan']);

        $this->get("/assets/lain/{$marka->id}")->assertRedirect('/login');
        $this->getJson('/peta/lain')->assertUnauthorized();
    }
}
