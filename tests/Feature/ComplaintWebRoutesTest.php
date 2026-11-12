<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Halaman aduan memakai rute dan controller Web sendiri: kirim dan cek status untuk warga,
 * daftar, detail, dan ubah tahap untuk petugas (login sesi).
 */
class ComplaintWebRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizens_submit_and_track_a_complaint_through_web_routes(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $asset = $this->asset();

        $this->postJson('/aduan', $this->payload($asset) + ['captcha_token' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['captcha_token']);
        $kode = $this->postJson('/aduan', $this->payload($asset) + ['captcha_token' => 'test-token'])
            ->assertCreated()
            ->assertJsonPath('kode', 'ADUAN-000001')
            ->assertJsonMissingPath('nama_pelapor')
            ->json('kode');

        $this->getJson("/aduan/status/{$kode}")->assertOk()
            ->assertJsonPath('status', 'baru')
            ->assertJsonPath('aset.kode', 'LPJU-0001')
            ->assertJsonMissingPath('nama_pelapor');
        $this->getJson('/aduan/status/ADUAN-999999')->assertNotFound();
    }

    public function test_staff_handle_complaints_with_a_session_and_stages_move_the_asset_status(): void
    {
        Http::fake(['google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $asset = $this->asset();
        $id = $this->postJson('/aduan', $this->payload($asset) + ['captcha_token' => 'test-token'])->json('id');

        $this->getJson('/complaints/data')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->getJson('/complaints/data?jenis_aset=lpju')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/complaints/{$id}/data")->assertOk()->assertJsonPath('nama_pelapor', 'Warga');

        $this->putJson("/complaints/{$id}/status", ['status_aduan' => 'dikonfirmasi', 'keterangan' => 'Dicek'])
            ->assertOk()->assertJsonPath('status_aduan', 'dikonfirmasi')->assertJsonPath('histories.0.keterangan', 'Dicek');
        $this->assertSame('rusak', $asset->fresh()->status);

        $this->putJson("/complaints/{$id}/status", ['status_aduan' => 'baru'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status_aduan']);
    }

    public function test_complaint_pages_call_web_routes(): void
    {
        $this->get('/aduan/cek')->assertOk()->assertDontSee('/api/', false);
        $this->get('/aduan')->assertOk()->assertDontSee('/api/aduan', false);

        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web');
        $this->get('/complaints')->assertOk()->assertDontSee('/api/', false);
        $this->get('/complaints/1')->assertOk()->assertDontSee('/api/', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Lpju $asset): array
    {
        return [
            'jenis_aset' => 'lpju', 'aset_id' => $asset->id, 'kategori_aduan' => 'lampu_mati',
            'nama_pelapor' => 'Warga', 'alamat_kejadian' => 'Jalan Kebumen', 'latitude' => -7.6786, 'longitude' => 109.6565,
            'deskripsi' => 'Lampu mati',
        ];
    }

    private function asset(): Lpju
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Panjer']);

        return Lpju::create([
            'desa_id' => $desa->id, 'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id,
            'alamat' => 'Jalan Kebumen', 'status' => 'baik', 'qr_code' => 'LPJU-0001',
            'petugas_id' => User::factory()->create(['role' => 'operator'])->id,
        ]);
    }
}
