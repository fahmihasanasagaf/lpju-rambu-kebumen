<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\AsetLain;
use App\Models\Desa;
use App\Models\Histori;
use App\Models\JenisAset;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_is_admin_only(): void
    {
        $this->getJson('/api/admin/overview')->assertUnauthorized();

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'sanctum')->getJson('/api/admin/overview')->assertForbidden();
    }

    public function test_overview_summarises_assets_complaints_activity_and_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Dishub']);
        User::factory()->count(2)->create(['role' => 'operator']);
        $kecamatan = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Gombong']);
        $desa = Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Wero']);
        $sumberDana = SumberDana::create(['nama_sumber' => 'APBD']);
        $base = ['desa_id' => $desa->id, 'sumber_dana_id' => $sumberDana->id, 'alamat' => 'Jalan', 'petugas_id' => $admin->id];

        $brokenLpju = Lpju::create($base + ['status' => 'rusak', 'qr_code' => 'LPJU-0001']);
        Lpju::create($base + ['status' => 'baik']);
        Rambu::create($base + ['status' => 'rusak', 'jenis_rambu' => 'Rambu peringatan']);
        Rambu::create($base + ['status' => 'perbaikan', 'jenis_rambu' => 'Rambu peringatan']);

        // Jenis tambahan dari Master data ikut dihitung, agar totalnya sama dengan halaman Data Aset.
        AsetLain::create($base + ['status' => 'rusak', 'jenis_aset_id' => JenisAset::create(['nama' => 'Marka jalan'])->id]);

        $complaint = ['aset_type' => Lpju::class, 'aset_id' => $brokenLpju->id, 'nama_pelapor' => 'Warga', 'kategori_aduan' => 'lainnya', 'deskripsi' => 'Rusak', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6];
        Aduan::create($complaint + ['status_aduan' => 'baru', 'tanggal_aduan' => now()->toDateString()]);
        Aduan::create($complaint + ['status_aduan' => 'selesai', 'tanggal_aduan' => now()->toDateString()]);
        Aduan::create($complaint + ['status_aduan' => 'diproses', 'tanggal_aduan' => now()->subYear()->toDateString()]);

        Histori::create(['aset_type' => Lpju::class, 'aset_id' => $brokenLpju->id, 'status_lama' => 'baik', 'status_baru' => 'rusak', 'diubah_oleh' => $admin->id, 'tanggal' => now()]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/overview')->assertOk();

        $response->assertJsonPath('assets.lpju', ['baik' => 1, 'perbaikan' => 0, 'rusak' => 1, 'total' => 2])
            ->assertJsonPath('assets.rambu', ['baik' => 0, 'perbaikan' => 1, 'rusak' => 1, 'total' => 2])
            ->assertJsonPath('assets.lain', ['baik' => 0, 'perbaikan' => 0, 'rusak' => 1, 'total' => 1])
            ->assertJsonPath('aduan', ['baru' => 1, 'dikonfirmasi' => 0, 'diproses' => 1, 'selesai' => 1, 'ditolak' => 0, 'total' => 3])
            ->assertJsonCount(6, 'aduan_trend')
            ->assertJsonPath('aduan_trend.5', ['bulan' => now()->format('Y-m'), 'masuk' => 2, 'selesai' => 1])
            ->assertJsonPath('kecamatan_rusak', [['kecamatan' => 'Gombong', 'total' => 3]])
            ->assertJsonPath('activity.0.kode', 'LPJU-0001')
            ->assertJsonPath('activity.0.pengubah', 'Admin Dishub')
            ->assertJsonPath('users', ['admin' => 1, 'operator' => 2]);
    }

    public function test_dashboard_shows_the_admin_layout_only_to_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->get('/dashboard')
            ->assertOk()
            ->assertSee('Mau melakukan apa?')
            ->assertSee('adminOverview()', false)
            ->assertSee('Administrasi')
            ->assertSee('Panel admin')
            ->assertDontSee('Selamat bekerja');

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator, 'web')->get('/dashboard')
            ->assertOk()
            ->assertSee('Selamat bekerja')
            ->assertDontSee('Mau melakukan apa?')
            ->assertDontSee('adminOverview()', false)
            ->assertDontSee('Administrasi');
    }
}
