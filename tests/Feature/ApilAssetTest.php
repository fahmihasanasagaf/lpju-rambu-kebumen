<?php

namespace Tests\Feature;

use App\Models\Apil;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * APIL memakai controller LPJU lewat pewarisan; test ini memastikan model, kode QR,
 * histori, aduan warga, dan penghalang hapus desa benar-benar memakai jenis APIL.
 */
class ApilAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_manages_apil_with_its_own_code_and_history(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$desa, $sumber] = $this->references();

        $payload = [
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Simpang Tugu Lawet',
            'latitude' => -7.6786, 'longitude' => 109.6565,
        ];
        $this->actingAs($operator, 'sanctum')->postJson('/api/apil', $payload)->assertUnprocessable()->assertJsonValidationErrors(['jenis_apil']);
        $this->postJson('/api/apil', $payload + ['jenis_apil' => 'Lampu kedip'])->assertUnprocessable()->assertJsonValidationErrors(['jenis_apil']);

        $created = $this->postJson('/api/apil', $payload + ['jenis_apil' => 'Lampu satu warna (warning light)'])
            ->assertCreated()->assertJsonPath('qr_code', 'APIL-0001');

        $id = $created->json('id');
        $this->assertDatabaseHas('apil', ['id' => $id, 'alamat' => 'Simpang Tugu Lawet', 'jenis_apil' => 'Lampu satu warna (warning light)']);
        $this->assertDatabaseCount('lpju', 0);

        $this->putJson("/api/apil/{$id}", ['status' => 'rusak'])->assertOk()->assertJsonPath('status', 'rusak');
        $this->assertDatabaseHas('histori', ['aset_type' => Apil::class, 'aset_id' => $id, 'status_baru' => 'rusak']);

        $this->getJson('/api/apil')->assertOk()->assertJsonPath('data.0.qr_code', 'APIL-0001');
        $this->getJson('/api/assets/map')->assertJsonPath('total_apil', 1)->assertJsonPath('data.0.jenis', 'apil');
        $this->get("/assets/apil/{$id}")->assertOk()->assertSee('Detail APIL')->assertSee('Jenis APIL');
        $this->getJson("/api/apil/{$id}")->assertJsonPath('jenis_apil', 'Lampu satu warna (warning light)');

        // Hapus aset khusus admin.
        $this->deleteJson("/api/apil/{$id}")->assertForbidden();
    }

    public function test_citizens_can_report_an_apil_and_villages_with_apil_cannot_be_deleted(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $admin = User::factory()->create(['role' => 'admin']);
        [$desa, $sumber] = $this->references();
        $apil = Apil::create([
            'desa_id' => $desa->id, 'sumber_dana_id' => $sumber->id, 'alamat' => 'Simpang Tugu Lawet',
            'status' => 'baik', 'petugas_id' => $admin->id, 'qr_code' => 'APIL-0001',
        ]);

        $this->postJson('/api/aduan', [
            'captcha_token' => 'test-token', 'jenis_aset' => 'apil', 'aset_id' => $apil->id, 'kategori_aduan' => 'lampu_mati',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Simpang Tugu Lawet', 'latitude' => -7.67, 'longitude' => 109.65,
            'deskripsi' => 'Lampu merah mati',
        ])->assertCreated();
        $this->assertDatabaseHas('aduan', ['aset_type' => Apil::class, 'aset_id' => $apil->id]);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/desa/{$desa->id}")->assertUnprocessable();

        $this->deleteJson("/api/apil/{$apil->id}")->assertOk();
        $this->assertDatabaseMissing('aduan', ['aset_type' => Apil::class, 'aset_id' => $apil->id]);
        $this->deleteJson("/api/desa/{$desa->id}")->assertOk();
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
