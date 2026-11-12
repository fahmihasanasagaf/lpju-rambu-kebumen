<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Setiap perbaikan mencatat operator penanggung jawab (yang datang memperbaiki), dipilih dari akun operator.
 */
class RepairResponsibleTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_a_complaint_repair_requires_an_operator_and_records_them(): void
    {
        [$asset, $admin, $teknisi] = $this->setUpAssetAndUsers();
        $aduan = Aduan::create([
            'aset_type' => Lpju::class, 'aset_id' => $asset->id, 'nama_pelapor' => 'Warga', 'kategori_aduan' => 'lampu_mati',
            'deskripsi' => 'Padam', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6,
            'status_aduan' => 'dikonfirmasi', 'tanggal_aduan' => now()->toDateString(),
        ]);
        $this->actingAs($admin, 'web');

        $this->getJson('/referensi/petugas')->assertOk()->assertExactJson([['id' => $teknisi->id, 'name' => 'Pak Teknisi']]);

        $this->putJson("/complaints/{$aduan->id}/status", ['status_aduan' => 'diproses'])
            ->assertUnprocessable()->assertJsonValidationErrors(['penanggung_jawab_id']);
        $this->putJson("/complaints/{$aduan->id}/status", ['status_aduan' => 'diproses', 'penanggung_jawab_id' => $admin->id])
            ->assertUnprocessable()->assertJsonPath('errors.penanggung_jawab_id.0', 'Petugas yang dipilih bukan akun operator.');

        $this->putJson("/complaints/{$aduan->id}/status", ['status_aduan' => 'diproses', 'penanggung_jawab_id' => $teknisi->id])
            ->assertOk()
            ->assertJsonPath('penanggung_jawab.name', 'Pak Teknisi')
            ->assertJsonPath('ditindak_oleh', $admin->id)
            ->assertJsonMissingPath('penanggung_jawab.email');
        $this->assertDatabaseHas('histori', ['aset_id' => $asset->id, 'status_baru' => 'perbaikan', 'diubah_oleh' => $admin->id, 'penanggung_jawab_id' => $teknisi->id]);
        $this->getJson('/dashboard/antrean/diproses')->assertJsonPath('data.0.penanggung_jawab', 'Pak Teknisi');

        // Operator yang tercatat sebagai penanggung jawab tidak bisa dihapus agar riwayatnya utuh.
        $this->deleteJson("/users/{$teknisi->id}")->assertUnprocessable();
    }

    public function test_marking_an_asset_for_repair_requires_an_operator_only_when_the_status_changes(): void
    {
        [$asset, , $teknisi] = $this->setUpAssetAndUsers();
        $this->actingAs($teknisi, 'web');

        $this->putJson("/assets/lpju/{$asset->id}", ['status' => 'perbaikan'])
            ->assertUnprocessable()->assertJsonValidationErrors(['penanggung_jawab_id']);
        $this->putJson("/assets/lpju/{$asset->id}", ['status' => 'perbaikan', 'penanggung_jawab_id' => $teknisi->id])->assertOk();
        $this->assertDatabaseHas('histori', ['aset_id' => $asset->id, 'status_baru' => 'perbaikan', 'penanggung_jawab_id' => $teknisi->id]);

        // Sudah dalam perbaikan: mengubah data lain tidak meminta penanggung jawab lagi.
        $this->putJson("/assets/lpju/{$asset->id}", ['status' => 'perbaikan', 'alamat' => 'Jalan Baru'])->assertOk();
        $this->getJson("/assets/lpju/{$asset->id}/data")->assertJsonPath('histori.0.penanggung_jawab.name', 'Pak Teknisi');
    }

    /** @return array{Lpju, User, User} */
    private function setUpAssetAndUsers(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teknisi = User::factory()->create(['role' => 'operator', 'name' => 'Pak Teknisi']);
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $asset = Lpju::create([
            'desa_id' => Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer'])->id,
            'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id,
            'alamat' => 'Jalan Kebumen', 'status' => 'rusak', 'petugas_id' => $admin->id,
        ]);

        return [$asset, $admin, $teknisi];
    }
}
