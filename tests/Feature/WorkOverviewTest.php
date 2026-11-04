<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\AduanHistory;
use App\Models\Desa;
use App\Models\Histori;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\Rambu;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_is_for_signed_in_staff_only(): void
    {
        $this->getJson('/api/overview')->assertUnauthorized();

        foreach (['admin', 'operator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'sanctum')->getJson('/api/overview')->assertOk();
        }
    }

    public function test_overview_builds_the_work_queue_attention_list_activity_and_performance(): void
    {
        Carbon::setTestNow('2026-10-28 09:00:00');
        $operator = User::factory()->create(['role' => 'operator']);
        $otherOperator = User::factory()->create(['role' => 'operator']);
        [$lpju, $brokenRambu, $repairLpju] = $this->assets($operator);

        $newest = $this->complaint($lpju, 'baru', '2026-10-27');
        $oldest = $this->complaint($lpju, 'baru', '2026-10-20');
        $this->complaint($lpju, 'dikonfirmasi', '2026-10-25');
        $this->complaint($lpju, 'ditolak', '2026-10-01');

        $finished = $this->complaint($lpju, 'selesai', '2026-10-24');
        $finished->forceFill(['created_at' => '2026-10-24 09:00:00'])->save();
        AduanHistory::create(['aduan_id' => $finished->id, 'status_lama' => 'diproses', 'status_baru' => 'selesai', 'diubah_oleh' => $operator->id])
            ->forceFill(['created_at' => '2026-10-26 21:00:00'])->save();

        Histori::create(['aset_type' => Rambu::class, 'aset_id' => $brokenRambu->id, 'status_lama' => 'baik', 'status_baru' => 'rusak', 'diubah_oleh' => $otherOperator->id, 'tanggal' => '2026-10-18 08:00:00']);
        Histori::create(['aset_type' => Lpju::class, 'aset_id' => $repairLpju->id, 'status_lama' => 'rusak', 'status_baru' => 'perbaikan', 'diubah_oleh' => $operator->id, 'tanggal' => '2026-10-27 08:00:00']);

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/overview')->assertOk();

        $response->assertJsonPath('aduan.baru', 2)
            ->assertJsonPath('aduan.ditolak', 1)
            ->assertJsonPath('assets', ['baik' => 1, 'perbaikan' => 1, 'rusak' => 1, 'total' => 3])
            ->assertJsonPath('queue.baru.0.id', $newest->id)
            ->assertJsonPath('queue.baru.1.id', $oldest->id)
            ->assertJsonPath('queue.baru.1.umur_hari', 8)
            ->assertJsonCount(1, 'queue.dikonfirmasi')
            ->assertJsonCount(0, 'queue.diproses')
            ->assertJsonPath('perlu_perhatian.0.kode', 'RAMBU-'.str_pad((string) $brokenRambu->id, 4, '0', STR_PAD_LEFT))
            ->assertJsonPath('perlu_perhatian.0.hari', 10)
            ->assertJsonPath('perlu_perhatian.1.status', 'perbaikan')
            ->assertJsonPath('kinerja.selesai_bulan_ini', 1)
            ->assertJsonPath('kinerja.rata_hari_selesai', 2.5)
            ->assertJsonPath('kinerja.tertua_terbuka_hari', 8);

        $activity = $response->json('aktivitas_saya');
        $this->assertSame(['aset', 'aduan'], array_column($activity, 'jenis'), 'Only my own changes, newest first.');
        $this->assertSame('perbaikan', $activity[0]['ke']);
        $this->assertSame('selesai', $activity[1]['ke']);
    }

    public function test_queue_lanes_page_through_complaints_three_at_a_time_newest_first(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$lpju] = $this->assets($operator);
        $complaints = collect(range(1, 6))->map(fn (int $day): Aduan => $this->complaint($lpju, 'baru', "2026-10-0{$day}"));

        $this->getJson('/api/overview/queue/baru')->assertUnauthorized();

        $this->actingAs($operator, 'sanctum')->getJson('/api/overview/queue/baru?page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 6)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $complaints[2]->id)
            ->assertJsonPath('data.0.aset_kode', 'LPJU-'.str_pad((string) $lpju->id, 4, '0', STR_PAD_LEFT));

        $this->actingAs($operator, 'sanctum')->getJson('/api/overview/queue/selesai')->assertNotFound();
    }

    public function test_both_dashboards_show_the_work_queue_with_role_specific_layouts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']), 'web')->get('/dashboard')
            ->assertOk()
            ->assertSee('operatorDashboard()', false)
            ->assertSee('Antrean aduan')
            ->assertSee('Aset perlu perhatian')
            ->assertSee('Aktivitas saya')
            ->assertDontSee('Kinerja penanganan');

        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')->get('/dashboard')
            ->assertOk()
            ->assertSee('adminOverview()', false)
            ->assertSee('Antrean aduan')
            ->assertSee('Kinerja penanganan')
            ->assertDontSee('operatorDashboard()', false);
    }

    /**
     * @return array{0: Lpju, 1: Rambu, 2: Lpju}
     */
    private function assets(User $petugas): array
    {
        $kecamatan = Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => $kecamatan->kode, 'kd_desa' => '001', 'desa' => 'Kebumen']);
        $base = ['desa_id' => $desa->id, 'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id, 'alamat' => 'Jalan', 'petugas_id' => $petugas->id];

        return [
            Lpju::create($base + ['status' => 'baik']),
            Rambu::create($base + ['status' => 'rusak', 'jenis_rambu' => 'Rambu peringatan']),
            Lpju::create($base + ['status' => 'perbaikan']),
        ];
    }

    private function complaint(Lpju $asset, string $status, string $date): Aduan
    {
        return Aduan::create([
            'aset_type' => Lpju::class, 'aset_id' => $asset->id, 'nama_pelapor' => 'Warga', 'kategori_aduan' => 'lampu_mati',
            'deskripsi' => 'Padam', 'alamat_kejadian' => 'Jalan', 'latitude' => -7.6, 'longitude' => 109.6,
            'status_aduan' => $status, 'tanggal_aduan' => $date,
        ]);
    }
}
