<?php

namespace Tests\Feature;

use App\Models\Aduan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Lpju;
use App\Models\SumberDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ComplaintTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizens_can_follow_a_complaint_without_seeing_personal_or_internal_details(): void
    {
        $aduan = $this->complaint();
        $operator = User::factory()->create(['role' => 'operator']);
        $this->travel(1)->hour();
        $this->actingAs($operator, 'sanctum')->putJson("/api/aduan/{$aduan->id}", ['status_aduan' => 'dikonfirmasi', 'keterangan' => 'Catatan internal petugas'])->assertOk();
        app('auth')->forgetGuards();

        $kode = 'ADUAN-'.str_pad((string) $aduan->id, 6, '0', STR_PAD_LEFT);
        $response = $this->getJson("/api/public/aduan/{$kode}")->assertOk();

        $response->assertJsonPath('kode', $kode)
            ->assertJsonPath('status', 'dikonfirmasi')
            ->assertJsonPath('kategori', 'lampu_mati')
            ->assertJsonPath('aset.kode', 'LPJU-0001')
            ->assertJsonPath('aset.kecamatan', 'Kebumen')
            ->assertJsonPath('tahapan.0.status', 'baru')
            ->assertJsonPath('tahapan.1.status', 'dikonfirmasi');

        foreach (['Budi Pelapor', '08123456789', 'Tiang miring dekat rumah saya', 'Catatan internal petugas', 'foto/aduan'] as $private) {
            $this->assertStringNotContainsString($private, $response->getContent());
        }
    }

    public function test_complaint_codes_are_accepted_in_common_forms_and_unknown_codes_are_not_found(): void
    {
        $aduan = $this->complaint();

        foreach (["ADUAN-00000{$aduan->id}", "aduan-{$aduan->id}", (string) $aduan->id] as $kode) {
            $this->getJson("/api/public/aduan/{$kode}")->assertOk()->assertJsonPath('status', 'baru');
        }

        $this->getJson('/api/public/aduan/ADUAN-999999')->assertNotFound()
            ->assertJsonPath('message', 'Nomor aduan tidak ditemukan. Periksa kembali nomor pada bukti laporan Anda.');
        $this->getJson('/api/public/aduan/LPJU-0001')->assertNotFound();
    }

    public function test_tracking_page_is_public_and_linked_from_the_landing_page_and_complaint_form(): void
    {
        $this->get(route('complaints.track'))->assertOk()->assertSee('Cek status aduan')->assertSee('Kembali ke beranda')->assertSee('complaintTrack()', false);
        $this->get('/')->assertSee(route('complaints.track'));
        $this->get(route('complaints.create'))->assertSee('Pantau status aduan');
    }

    public function test_stage_list_marks_skipped_stages_and_ends_a_rejected_complaint_at_closed(): void
    {
        $view = file_get_contents(resource_path('views/complaints/track.blade.php'));
        preg_match('/<script>(.*)<\/script>/s', $view, $match);
        $script = $match[1]."\n"
            .'const steps = (status, reached) => { const page = complaintTrack(); page.result = { status, tahapan: reached.map((s) => ({ status: s, waktu: "2026-10-28T08:00:00Z" })) }; return page.steps.map((step) => `${step.status}:${step.state}`); };'
            .'process.stdout.write(JSON.stringify({'
            .'skipped: steps("diproses", ["baru", "diproses"]),'
            .'rejected: steps("ditolak", ["baru", "dikonfirmasi", "ditolak"]),'
            .'}));';

        $process = new Process(['node', '--input-type=module', '-e', $script]);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['baru:done', 'dikonfirmasi:skipped', 'diproses:current', 'selesai:pending'], $result['skipped']);
        $this->assertSame(['baru:done', 'dikonfirmasi:done', 'ditolak:current'], $result['rejected']);
    }

    private function complaint(): Aduan
    {
        Kecamatan::create(['kode' => '01', 'kecamatan' => 'Kebumen']);
        $desa = Desa::create(['kd_kec' => '01', 'kd_desa' => '001', 'desa' => 'Kebumen']);
        $asset = Lpju::create([
            'desa_id' => $desa->id, 'sumber_dana_id' => SumberDana::create(['nama_sumber' => 'APBD'])->id, 'alamat' => 'Jalan Pahlawan',
            'status' => 'baik', 'petugas_id' => User::factory()->create(['role' => 'operator'])->id, 'qr_code' => 'LPJU-0001',
        ]);

        return Aduan::create([
            'aset_type' => Lpju::class, 'aset_id' => $asset->id, 'nama_pelapor' => 'Budi Pelapor', 'kontak_pelapor' => '08123456789',
            'kategori_aduan' => 'lampu_mati', 'deskripsi' => 'Tiang miring dekat rumah saya', 'alamat_kejadian' => 'Jalan Pahlawan',
            'latitude' => -7.6, 'longitude' => 109.6, 'foto' => 'foto/aduan/x.jpg', 'status_aduan' => 'baru', 'tanggal_aduan' => now()->toDateString(),
        ]);
    }
}
